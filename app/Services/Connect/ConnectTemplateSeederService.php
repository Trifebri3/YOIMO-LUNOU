<?php

namespace App\Services\Connect;

use App\Models\ConnectTemplate;

class ConnectTemplateSeederService
{
    public static function ensureDefaults(): void
    {
        if (ConnectTemplate::exists()) {
            return;
        }

        $defaults = [
            [
                'event_type' => 'new_submission_admin',
                'name' => 'Notifikasi Laporan Baru ke Admin (WhatsApp)',
                'channel' => 'whatsapp',
                'subject' => 'YOIN Connect: Laporan Baru {{ticket_code}}',
                'body' => "*YOIN Connect Notification*\n*{{type}} Baru* ({{ticket_code}})\n\nHalo, Tim!\nTerdapat penyampaian baru melalui YOIN Connect.\n\n*Detail Laporan:*\n• Project: {{project}}\n• Pengirim: {{name}} ({{phone}})\n• Bagian/Topik: {{section}}\n• Prioritas: {{priority}}\n• Deadline/Jadwal: {{deadline}}\n\n*Deskripsi:*\n{{description}}\n\nSilakan buka dashboard YOIN Connect untuk meninjau dan menindaklanjuti.\n_Untuk menu lainnya, silakan ketik /digiservice_",
            ],
            [
                'event_type' => 'new_submission_admin',
                'name' => 'Notifikasi Laporan Baru ke Admin (Email)',
                'channel' => 'email',
                'subject' => '[YOIN Connect] {{type}} Baru - {{project}} ({{ticket_code}})',
                'body' => "Halo Tim YOIN Connect,\n\nTerdapat laporan baru yang masuk:\n\nKode Tiket: {{ticket_code}}\nJenis: {{type}}\nProject: {{project}}\nPengirim: {{name}} ({{phone}})\nBagian/Topik: {{section}}\nPrioritas: {{priority}}\nDeadline/Jadwal: {{deadline}}\n\nDeskripsi:\n{{description}}\n\nSilakan login ke Dashboard YOIN Connect untuk menindaklanjuti.",
            ],
            [
                'event_type' => 'status_reviewed',
                'name' => 'Update Status: Reviewed (WhatsApp)',
                'channel' => 'whatsapp',
                'subject' => 'Status Diperbarui: Reviewed',
                'body' => "Halo, {{name}}!\n\nLaporan Anda ({{ticket_code}}) pada project *{{project}}* telah *ditinjau (Reviewed)* oleh tim kami.\n\nCatatan tim:\n{{notes}}\n\nKami akan segera mengabarkan tahap tindak lanjut berikutnya.\nTerima kasih!\n*YOIN Team*\n\n_Untuk menu lainnya, silakan ketik /digiservice_",
            ],
            [
                'event_type' => 'status_in_progress',
                'name' => 'Update Status: In Progress (WhatsApp)',
                'channel' => 'whatsapp',
                'subject' => 'Status Diperbarui: In Progress',
                'body' => "Halo, {{name}}!\n\nKami informasikan bahwa laporan/revisi Anda ({{ticket_code}}) pada project *{{project}}* saat ini sedang *dikerjakan (In Progress)*.\n\nCatatan tim:\n{{notes}}\n\nKami akan menyesuaikan tindak lanjut dengan ritme kerja tim.\nTerima kasih!\n*YOIN Team*\n\n_Untuk menu lainnya, silakan ketik /digiservice_",
            ],
            [
                'event_type' => 'status_revision_requested',
                'name' => 'Update Status: Revision Requested (WhatsApp)',
                'channel' => 'whatsapp',
                'subject' => 'Status Diperbarui: Revision Requested',
                'body' => "Halo, {{name}}!\n\nTerkait laporan Anda ({{ticket_code}}) pada project *{{project}}*, tim membutuhkan informasi atau penyesuaian tambahan (*Revision Requested*).\n\nCatatan tim:\n{{notes}}\n\nSilakan balas melalui /digiservice atau hubungi tim terkait.\n*YOIN Team*\n\n_Untuk menu lainnya, silakan ketik /digiservice_",
            ],
            [
                'event_type' => 'status_completed',
                'name' => 'Update Status: Completed (WhatsApp)',
                'channel' => 'whatsapp',
                'subject' => 'Status Diperbarui: Completed',
                'body' => "Halo, {{name}}!\n\nTerima kasih atas update dan penyampaiannya.\nKami informasikan bahwa pekerjaan/revisi yang kamu sampaikan ({{ticket_code}}) pada project *{{project}}* telah diperbarui statusnya menjadi *Completed*.\n\nCatatan tim:\n{{notes}}\n\nSilakan melakukan pengecekan kembali atau menyampaikan apabila masih terdapat hal yang perlu disesuaikan.\nKami akan menyesuaikan tindak lanjut dengan ritme dan kepadatan pekerjaan tim.\n\nTerima kasih atas kontribusinya!\n*YOIN Team*\n\n_Untuk menu lainnya, silakan ketik /digiservice_",
            ],
            [
                'event_type' => 'status_completed',
                'name' => 'Update Status: Completed (Email)',
                'channel' => 'email',
                'subject' => '[YOIN Connect] Laporan {{ticket_code}} Selesai (Completed)',
                'body' => "Halo {{name}},\n\nLaporan Anda ({{ticket_code}}) pada project {{project}} telah diperbarui statusnya menjadi Completed.\n\nCatatan:\n{{notes}}\n\nTerima kasih atas kontribusinya!\nYOIN Team",
            ],
            [
                'event_type' => 'status_rejected',
                'name' => 'Update Status: Rejected (WhatsApp)',
                'channel' => 'whatsapp',
                'subject' => 'Status Diperbarui: Rejected',
                'body' => "Halo, {{name}}!\n\nLaporan Anda ({{ticket_code}}) pada project *{{project}}* saat ini berstatus *Rejected*.\n\nAlasan/Catatan tim:\n{{notes}}\n\nSilakan hubungi tim jika diperlukan klarifikasi lebih lanjut.\n*YOIN Team*\n\n_Untuk menu lainnya, silakan ketik /digiservice_",
            ],
            [
                'event_type' => 'reminder_deadline',
                'name' => 'Pengingat Deadline (WhatsApp)',
                'channel' => 'whatsapp',
                'subject' => '[YOIN Connect] Pengingat Deadline {{ticket_code}}',
                'body' => "⏰ *YOIN Connect Smart Reminder*\n\nPengingat deadline untuk laporan *{{ticket_code}}*:\n• Project: {{project}}\n• Bagian: {{section}}\n• Status: {{status}}\n• Deadline: {{deadline}}\n\nMohon segera ditinjau dan diperbarui progresnya di dashboard YOIN Connect.\n\n_Untuk menu lainnya, silakan ketik /digiservice_",
            ],
            [
                'event_type' => 'reminder_stale',
                'name' => 'Pengingat Pekerjaan Tertunda (WhatsApp)',
                'channel' => 'whatsapp',
                'subject' => '[YOIN Connect] Pekerjaan Belum Diperbarui {{ticket_code}}',
                'body' => "🔔 *YOIN Connect Reminder*\n\nLaporan *{{ticket_code}}* pada project *{{project}}* masih berstatus *{{status}}* dan belum diperbarui.\n\n• Bagian: {{section}}\n• Pelapor: {{name}}\n\nSilakan cek dashboard YOIN Connect untuk tindak lanjut.\n\n_Untuk menu lainnya, silakan ketik /digiservice_",
            ],
        ];

        foreach ($defaults as $item) {
            ConnectTemplate::create(array_merge($item, ['is_active' => true]));
        }
    }
}
