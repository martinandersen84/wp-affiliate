<?php

namespace WPAffiliate\App\Admin;

defined('ABSPATH') or exit;

use WPAffiliate\App\Services\CommissionNotes;
use WPAffiliate\App\Helpers\Functions;
use WPAffiliate\App\Services\Database;
use WPAffiliate\Core\Models\Affiliate;
use WPAffiliate\Core\Models\CommissionEarning;
use WPAffiliate\Core\Models\Customer;
use WPAffiliate\Core\Models\Member;
use WPAffiliate\Core\Models\Order;
use WPAffiliate\Core\Models\Program;
use WPAffiliate\Core\Models\Transaction;

/**
 * Gestion de comisiones desde el panel de administracion.
 *
 * Toda operacion que cambia el estado de una comision ajusta el ledger de
 * transacciones en la misma transaccion de base de datos, de forma que el
 * balance del afiliado nunca queda descuadrado.
 */
class Commissions
{
    /**
     * Crear comision manual.
     */
    public static function create(array $data)
    {
        Database::beginTransaction();

        try {
            $affiliateId = (int)$data['affiliate_id'];
            $programId   = (int)$data['program_id'];
            $amount      = (float)$data['commission_amount'];
            $currency    = $data['currency'] ?: Functions::getSelectedCurrency();
            $reason      = $data['reason'] ?: __('Comisión creada manualmente', 'wp-affiliate');
            $status      = $data['status'] ?? CommissionEarning::PENDING;
            $wcOrderId   = !empty($data['wc_order_id']) ? (int)$data['wc_order_id'] : null;
            $note        = trim((string)($data['affiliate_note'] ?? ''));

            if (!Affiliate::query()->find($affiliateId)) {
                throw new \Exception(__('Afiliado no encontrado', 'wp-affiliate'));
            }

            if (!Program::query()->find($programId)) {
                throw new \Exception(__('Programa no encontrado', 'wp-affiliate'));
            }

            if ($amount <= 0) {
                throw new \Exception(__('El importe debe ser mayor que 0', 'wp-affiliate'));
            }

            if (!in_array($status, self::validStatuses(), true)) {
                throw new \Exception(__('Estado inválido', 'wp-affiliate'));
            }

            $relayOrderId = $wcOrderId ? self::resolveOrderId($wcOrderId, $affiliateId, $programId, $reason) : null;

            CommissionEarning::query()->create([
                'affiliate_id'        => $affiliateId,
                'order_id'            => $relayOrderId,
                'program_id'          => $programId,
                'commission_amount'   => $amount,
                'commission_currency' => $currency,
                'show_commission'     => 1,
                'status'              => $status,
                'reason'              => $reason,
                'affiliate_note'      => $note !== '' ? $note : null,
                'affiliate_note_auto' => 0,
                'type'                => 'commission',
                'date_created'        => Functions::currentUTCTime(),
                'created_at'          => Functions::currentUTCTime(),
                'updated_at'          => Functions::currentUTCTime(),
            ]);

            $commissionId = CommissionEarning::query()->lastInsertedId();

            if ($status === CommissionEarning::APPROVED) {
                self::credit($affiliateId, $amount, $currency, $commissionId, "Manual Commission Approved #{$commissionId}");
            }

            Database::commit();

            return [true, $commissionId, __('Comisión creada correctamente', 'wp-affiliate')];
        } catch (\Throwable $e) {
            Database::rollBack();

            return [false, null, $e->getMessage()];
        }
    }

    /**
     * Editar comision existente: importe, estado y motivo.
     */
    public static function update($commissionId, array $data)
    {
        Database::beginTransaction();

        try {
            $commission = CommissionEarning::query()->where('id = %d', [$commissionId])->firstOrFail();

            $newAmount = isset($data['commission_amount']) ? (float)$data['commission_amount'] : (float)$commission->commission_amount;
            $newStatus = $data['status'] ?? $commission->status;
            $newReason = $data['reason'] ?? $commission->reason;
            $postedNote = array_key_exists('affiliate_note', $data) ? trim((string)$data['affiliate_note']) : null;
            $currentNote = trim((string)($commission->affiliate_note ?? ''));

            if ($newAmount <= 0) {
                throw new \Exception(__('El importe debe ser mayor que 0', 'wp-affiliate'));
            }

            if (!in_array($newStatus, self::validStatuses(), true)) {
                throw new \Exception(__('Estado inválido', 'wp-affiliate'));
            }

            $oldAmount = (float)$commission->commission_amount;
            $oldStatus = $commission->status;
            $currency  = $commission->commission_currency;
            $affId     = $commission->affiliate_id;

            CommissionEarning::query()->update([
                'commission_amount' => $newAmount,
                'status'            => $newStatus,
                'reason'            => $newReason,
                'updated_at'        => Functions::currentUTCTime(),
            ], ['id' => $commissionId]);

            self::reconcileBalance($affId, $currency, $commissionId, $oldStatus, $newStatus, $oldAmount, $newAmount);

            if ($oldStatus !== $newStatus) {
                CommissionNotes::afterStatusChange($commissionId, $newStatus);
            }

            // Nota para el afiliado editada a mano.
            if ($postedNote !== null && $postedNote !== $currentNote) {
                CommissionNotes::setManual($commissionId, $postedNote);
            }

            if ($oldStatus !== $newStatus) {
                self::notifyAffiliate($commissionId, $affId, $newStatus);
            }

            Database::commit();

            return [true, __('Comisión actualizada', 'wp-affiliate')];
        } catch (\Throwable $e) {
            Database::rollBack();

            return [false, $e->getMessage()];
        }
    }

    /**
     * Cambia el estado de una comision (aprobar / rechazar / volver a pendiente)
     * ajustando el balance. Es la operacion que usa la accion rapida del listado.
     */
    public static function changeStatus($commissionId, $newStatus)
    {
        if (!in_array($newStatus, self::validStatuses(), true)) {
            return [false, __('Estado inválido', 'wp-affiliate')];
        }

        Database::beginTransaction();

        try {
            $commission = CommissionEarning::query()->where('id = %d', [(int)$commissionId])->firstOrFail();

            $oldStatus = $commission->status;

            if ($oldStatus === $newStatus) {
                Database::commit();

                return [true, __('La comisión ya estaba en ese estado', 'wp-affiliate')];
            }

            $amount = (float)$commission->commission_amount;

            CommissionEarning::query()->update([
                'status'     => $newStatus,
                'updated_at' => Functions::currentUTCTime(),
            ], ['id' => $commission->id]);

            self::reconcileBalance(
                $commission->affiliate_id,
                $commission->commission_currency,
                $commission->id,
                $oldStatus,
                $newStatus,
                $amount,
                $amount
            );

            CommissionNotes::afterStatusChange($commission->id, $newStatus);

            self::notifyAffiliate($commission->id, $commission->affiliate_id, $newStatus);

            Database::commit();

            return [true, __('Estado de la comisión actualizado', 'wp-affiliate')];
        } catch (\Throwable $e) {
            Database::rollBack();

            return [false, $e->getMessage()];
        }
    }

    /**
     * Cambia el estado de varias comisiones a la vez.
     * Cada una se procesa por separado para que un fallo no bloquee al resto.
     */
    public static function bulkChangeStatus(array $ids, $newStatus)
    {
        $ok = 0;
        $failed = 0;
        $lastError = '';

        foreach ($ids as $id) {
            [$success, $message] = self::changeStatus((int)$id, $newStatus);

            if ($success) {
                $ok++;
            } else {
                $failed++;
                $lastError = $message;
            }
        }

        if ($failed === 0) {
            return [true, sprintf(
                _n('%d comisión actualizada', '%d comisiones actualizadas', $ok, 'wp-affiliate'),
                $ok
            )];
        }

        return [false, sprintf(
            __('%1$d actualizadas, %2$d con error. Último error: %3$s', 'wp-affiliate'),
            $ok,
            $failed,
            $lastError
        )];
    }

    /**
     * Ajusta el ledger de transacciones al pasar de un estado/importe a otro.
     */
    private static function reconcileBalance($affiliateId, $currency, $commissionId, $oldStatus, $newStatus, $oldAmount, $newAmount)
    {
        $wasApproved = ($oldStatus === CommissionEarning::APPROVED);
        $isApproved  = ($newStatus === CommissionEarning::APPROVED);

        if (!$wasApproved && $isApproved) {
            self::credit($affiliateId, $newAmount, $currency, $commissionId, "Commission Approved #{$commissionId}");

            return;
        }

        if ($wasApproved && !$isApproved) {
            self::debit($affiliateId, $oldAmount, $currency, $commissionId, "Commission {$newStatus} #{$commissionId}");

            return;
        }

        if ($wasApproved && $isApproved && abs($newAmount - $oldAmount) > 0.001) {
            $diff = $newAmount - $oldAmount;

            if ($diff > 0) {
                self::credit($affiliateId, abs($diff), $currency, $commissionId, "Commission Amount Adjusted #{$commissionId}");
            } else {
                self::debit($affiliateId, abs($diff), $currency, $commissionId, "Commission Amount Adjusted #{$commissionId}");
            }
        }
    }

    private static function credit($affiliateId, $amount, $currency, $commissionId, $note)
    {
        Transaction::query()->create([
            'affiliate_id'         => $affiliateId,
            'type'                 => Transaction::CREDIT,
            'currency'             => $currency,
            'amount'               => $amount,
            'system_note'          => $note,
            'transactionable_id'   => $commissionId,
            'transactionable_type' => 'commission',
            'created_at'           => Functions::currentUTCTime(),
        ]);
    }

    private static function debit($affiliateId, $amount, $currency, $commissionId, $note)
    {
        Transaction::query()->create([
            'affiliate_id'         => $affiliateId,
            'type'                 => Transaction::DEBIT,
            'currency'             => $currency,
            'amount'               => $amount,
            'system_note'          => $note,
            'transactionable_id'   => $commissionId,
            'transactionable_type' => 'commission',
            'created_at'           => Functions::currentUTCTime(),
        ]);
    }

    /**
     * El email de cambio de estado necesita un pedido vinculado.
     */
    private static function notifyAffiliate($commissionId, $affiliateId, $newStatus)
    {
        $reloaded = CommissionEarning::query()->where('id = %d', [$commissionId])->first();

        if (!$reloaded || !$reloaded->order_id) {
            return;
        }

        $affiliate = Affiliate::query()->find($affiliateId);
        $member = $affiliate ? Member::query()->find($affiliate->member_id) : null;

        if ($affiliate && $member) {
            CommissionEarning::sendCommissionStatusMail($newStatus, $reloaded, $affiliate, $member);
        }
    }

    /**
     * Devuelve el id interno del pedido, registrandolo desde WooCommerce si hace falta.
     */
    private static function resolveOrderId($wcOrderId, $affiliateId, $programId, &$reason)
    {
        $order = Order::query()->where('woo_order_id = %d', [$wcOrderId])->first();

        if ($order) {
            return $order->id;
        }

        $wcOrder = function_exists('wc_get_order') ? wc_get_order($wcOrderId) : null;

        if (!$wcOrder || !$wcOrder instanceof \WC_Order) {
            $reason .= sprintf(' [WC Order #%d - not found in WC]', $wcOrderId);

            return null;
        }

        $customerMember = Member::query()
            ->where("email = %s", [$wcOrder->get_billing_email()])
            ->where("type = %s", ['customer'])
            ->first();

        $customerId = null;

        if ($customerMember) {
            $customer = Customer::query()
                ->where("member_id = %d", [$customerMember->id])
                ->where("affiliate_id = %d", [$affiliateId])
                ->first();

            $customerId = $customer ? $customer->id : null;
        }

        $affiliate = Affiliate::query()->find($affiliateId);

        Order::query()->create([
            'woo_order_id'            => $wcOrder->get_id(),
            'customer_id'             => $customerId,
            'affiliate_id'            => $affiliateId,
            'program_id'              => $affiliate->program_id ?? $programId,
            'currency'                => $wcOrder->get_currency(),
            'total_amount'            => $wcOrder->get_total(),
            'calculated_total_amount' => $wcOrder->get_total(),
            'medium'                  => 'manual',
            'ordered_at'              => $wcOrder->get_date_created()
                ? gmdate('Y-m-d H:i:s', $wcOrder->get_date_created()->getTimestamp())
                : Functions::currentUTCTime(),
            'order_status'            => $wcOrder->get_status(),
            'created_at'              => Functions::currentUTCTime(),
            'updated_at'              => Functions::currentUTCTime(),
        ]);

        $reason .= sprintf(' [WC Order #%d - auto-registered]', $wcOrderId);

        return Order::query()->lastInsertedId();
    }

    public static function listCommissions($filters = [], $page = 1, $perPage = 30)
    {
        $table        = CommissionEarning::getTableName();
        $affiliateTbl = Affiliate::getTableName();
        $memberTbl    = Member::getTableName();
        $programTbl   = Program::getTableName();
        $orderTbl     = Order::getTableName();

        $query = CommissionEarning::query()
            ->select("{$table}.*, {$memberTbl}.first_name, {$memberTbl}.last_name, {$memberTbl}.email, {$programTbl}.title as program_name, {$orderTbl}.woo_order_id")
            ->leftJoin("{$affiliateTbl}", "{$affiliateTbl}.id = {$table}.affiliate_id")
            ->leftJoin("{$memberTbl}", "{$memberTbl}.id = {$affiliateTbl}.member_id")
            ->leftJoin("{$programTbl}", "{$programTbl}.id = {$table}.program_id")
            ->leftJoin("{$orderTbl}", "{$orderTbl}.id = {$table}.order_id")
            ->orderBy("{$table}.id", 'DESC');

        if (!empty($filters['status'])) {
            $query->where("{$table}.status = %s", [$filters['status']]);
        }

        if (!empty($filters['affiliate_id'])) {
            $query->where("{$table}.affiliate_id = %d", [(int)$filters['affiliate_id']]);
        }

        if (!empty($filters['search'])) {
            $s = '%' . $filters['search'] . '%';
            $query->where(
                "({$memberTbl}.first_name LIKE %s OR {$memberTbl}.last_name LIKE %s OR {$memberTbl}.email LIKE %s OR {$orderTbl}.woo_order_id LIKE %s)",
                [$s, $s, $s, $s]
            );
        }

        $total = $query->count();
        $rows = $query->limit($perPage)->offset(($page - 1) * $perPage)->get();

        return [$rows, $total];
    }

    /**
     * Totales por estado, para las pestañas de conteo del listado.
     */
    public static function countsByStatus()
    {
        $table = CommissionEarning::getTableName();

        $rows = CommissionEarning::query()
            ->select("status, COUNT(*) as total")
            ->groupBy("{$table}.status")
            ->get();

        $counts = ['' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];

        foreach ($rows as $row) {
            $counts[$row->status] = (int)$row->total;
            $counts[''] += (int)$row->total;
        }

        return $counts;
    }

    public static function getById($id)
    {
        return CommissionEarning::query()->where('id = %d', [(int)$id])->first();
    }

    public static function validStatuses()
    {
        return [
            CommissionEarning::PENDING,
            CommissionEarning::APPROVED,
            CommissionEarning::REJECTED,
        ];
    }
}
