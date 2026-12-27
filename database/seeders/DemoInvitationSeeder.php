<?php

namespace Database\Seeders;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoInvitationSeeder extends Seeder
{
    public function run(): void
    {
        $demoUser = User::updateOrCreate(
            ['email' => 'demo@khitan.test'],
            [
                'name' => 'Keluarga Demo',
                'password' => Str::password(16),
                'phone' => '6281234567890',
                'role' => 'customer',
                'is_active' => true,
            ]
        );

        $this->createDemo($demoUser, 'khitan-classic', 'demo-khitan-classic', [
            'title' => 'Tasyakuran Khitanan Rafa',
            'child_name' => 'Rafa Aditya Pratama',
            'child_nickname' => 'Rafa',
            'host_name' => 'Keluarga Pratama',
            'is_portfolio' => true,
        ]);

        // Undangan contoh untuk template trial (KhitanLite) — preview katalog.
        $this->createDemo($demoUser, 'khitan-lite', 'demo-khitan-lite', [
            'title' => 'Contoh Undangan KhitanLite',
            'child_name' => 'Dafi Naufal Hakim',
            'child_nickname' => 'Dafi',
            'host_name' => 'Keluarga Hakim',
            'is_portfolio' => false,
        ]);
    }

    private function createDemo(User $owner, string $templateSlug, string $invitationSlug, array $overrides): void
    {
        $template = Template::where('slug', $templateSlug)->firstOrFail();

        $invitation = Invitation::updateOrCreate(
            ['slug' => $invitationSlug],
            array_replace([
                'user_id' => $owner->id,
                'template_id' => $template->id,
                'title' => 'Contoh Undangan Khitanan',
                'child_name' => 'Rafa Aditya Pratama',
                'child_nickname' => 'Rafa',
                'event_date' => '2027-01-16 08:00:00',
                'address' => 'Kediaman Keluarga, Jl. Melati No. 12, Sukabumi',
                'quote' => "Ya Allah, limpahkanlah shalawat serta salam kepada junjungan kami Nabi Muhammad SAW.\n\nAnak adalah amanah yang harus dijaga dan dididik. Dengan memohon rahmat dan ridha Allah SWT, kami bermaksud menyelenggarakan tasyakuran khitanan putra kami.",
                'agenda' => [
                    ['time' => '08.00', 'title' => 'Sambutan Keluarga'],
                    ['time' => '08.30', 'title' => 'Tasyakuran Khitan & Makan Siang'],
                    ['time' => '10.30', 'title' => 'Doa Bersama'],
                ],
                'features' => [
                    'countdown' => true,
                    'music' => true,
                    'amplop' => true,
                    'rsvp' => true,
                    'gallery' => true,
                    'coverLock' => true,
                    'autoScroll' => false,
                ],
                'gallery' => ['1.jpg', '2.jpg', '3.jpg', '4.jpg', '5.jpg', '6.jpg'],
                'backgrounds' => ['3.jpg', '1.jpg'],
                'wa_number' => '6281234567890',
                'host_name' => 'Keluarga Pratama',
                'share_message' => "Assalamu'alaikum, kami mengundang {nama} untuk menghadiri tasyakuran khitanan putra kami. Undangan: {link}",
                'is_portfolio' => true,
                'status' => 'published',
            ], $overrides)
        );

        if ($invitation->is_portfolio) {
            $guests = [
                ['name' => 'Bapak Hasan', 'wa_number' => '6281234567891'],
                ['name' => 'Bu Aminah', 'wa_number' => null],
            ];

            foreach ($guests as $guest) {
                InvitationGuest::updateOrCreate(
                    ['invitation_id' => $invitation->id, 'name' => $guest['name']],
                    ['wa_number' => $guest['wa_number'], 'token' => (string) Str::uuid()]
                );
            }
        }
    }
}
