<?php

namespace App\Services;

use App\Mail\CustomerAccountDeletedMail;
use App\Models\Customer;
use Throwable;

class CustomerDeletionService
{
    public function __construct(private StoreMailer $mailer)
    {
    }

    /**
     * Soft-delete a customer account and send an email notification when an address exists.
     *
     * @return array{flash_type: 'success'|'error', message: string, email_sent: bool}
     */
    public function deleteWithNotification(Customer $customer): array
    {
        $customer->loadMissing('store');

        $store = $customer->store;
        $name = $customer->name;
        $email = trim((string) ($customer->email ?? ''));
        $remainingPoints = (int) $customer->total_points;
        $deletedAt = now()->translatedFormat('d M Y, H:i') . ' WIB';

        $customer->delete();

        if ($email === '' || ! $store) {
            return [
                'flash_type' => 'success',
                'message' => "Akun pelanggan {$name} berhasil dihapus.",
                'email_sent' => false,
            ];
        }

        try {
            $this->mailer->send(
                $store,
                $email,
                new CustomerAccountDeletedMail(
                    storeName: $store->effectiveSenderName(),
                    storeAddress: $store->address,
                    customerName: $name,
                    remainingPoints: $remainingPoints,
                    deletedAt: $deletedAt,
                )
            );

            return [
                'flash_type' => 'success',
                'message' => "Akun pelanggan {$name} berhasil dihapus dan notifikasi telah dikirim ke {$email}.",
                'email_sent' => true,
            ];
        } catch (Throwable $e) {
            report($e);

            return [
                'flash_type' => 'success',
                'message' => "Akun pelanggan {$name} berhasil dihapus, namun email notifikasi ke {$email} gagal dikirim ({$e->getMessage()}).",
                'email_sent' => false,
            ];
        }
    }
}

