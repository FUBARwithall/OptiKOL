<?php

namespace Database\Seeders;

use App\Models\Kol;
use App\Models\Persona;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductAndPersonaSeeder extends Seeder
{
    public function run(): void
    {
        $personasData = [
            [
                'name' => 'Motovlog & Automotive',
                'category' => 'Automotive',
                'description' => 'Kreator fokus konten motor, otomotif, touring, dan review riding gear.',
            ],
            [
                'name' => 'Daily Commuter',
                'category' => 'Automotive',
                'description' => 'Pekerja kantoran / urban commuter yang bepergian harian naik motor atau KRL/MRT.',
            ],
            [
                'name' => 'Gunpla & Toys Reviewer',
                'category' => 'Pop Culture',
                'description' => 'Hobi merakit gunpla, koleksi action figure, unboxing kit, dan pop-culture.',
            ],
            [
                'name' => 'Conversation Starter & Media',
                'category' => 'Media',
                'description' => 'Akun komik, meme kreatif visual, dan diskusi topik viral media.',
            ],
            [
                'name' => 'Outdoor & Travel Explorer',
                'category' => 'Travel & Outdoor',
                'description' => 'Kreator petualangan alam bebas, hiking, backpacking, dan solo travel.',
            ],
            [
                'name' => 'Family Driven & Parenting',
                'category' => 'Family',
                'description' => 'Konten keluarga muda, tips traveling bersama anak, dan kebutuhan perlengkapan keluarga.',
            ],
            [
                'name' => 'Urban Streetwear & OOTD',
                'category' => 'Fashion',
                'description' => 'Kreator gaya kasual urban, airport styling, dan outfit sehari-hari.',
            ],
            [
                'name' => 'Tech & Desk Setup',
                'category' => 'Tech',
                'description' => 'Reviewer gadget, tas laptop kerja, dan work-from-anywhere gear.',
            ],
        ];

        $createdPersonas = [];
        foreach ($personasData as $data) {
            $createdPersonas[$data['name']] = Persona::firstOrCreate(
                ['name' => $data['name']],
                $data
            );
        }

        $productsData = [
            [
                'name' => 'Gaesa',
                'category' => 'Backpack',
                'sku' => 'TRC-BP-GAESA',
                'price' => 389000,
                'description' => 'Tas ransel harian dengan desain clean, kompartemen laptop 14 inch, dan bahan tahan air.',
            ],
            [
                'name' => 'Aichi',
                'category' => 'Waistbag',
                'sku' => 'TRC-WB-AICHI',
                'price' => 198000,
                'description' => 'Waistbag ramping untuk membawa esensial harian seperti smartphone, dompet, dan kunci.',
            ],
            [
                'name' => 'Metro Ride 20L',
                'category' => 'Backpack',
                'sku' => 'TRC-BP-METRO20',
                'price' => 449000,
                'description' => 'Backpack tangguh khusus rider dan commuter harian dengan quick-access pocket dan raincover.',
            ],
            [
                'name' => 'Kanzaki 30L',
                'category' => 'Travel Gear',
                'sku' => 'TRC-BP-KNZ30',
                'price' => 589000,
                'description' => 'Cabin-size travel backpack 30L untuk perjalanan dinas atau liburan 3-4 hari.',
            ],
            [
                'name' => 'Takahiro',
                'category' => 'Waistbag',
                'sku' => 'TRC-WB-TKH',
                'price' => 229000,
                'description' => 'Sling & waistbag ergonomis dengan material water-repellent.',
            ],
            [
                'name' => 'Gifting for Suami (Bundle)',
                'category' => 'Bundle',
                'sku' => 'TRC-BDL-SUAMI',
                'price' => 550000,
                'description' => 'Paket kurasi hadiah pria berisi backpack urban dan dompet organizer eksklusif.',
            ],
            [
                'name' => 'Shikoku 22L',
                'category' => 'Backpack',
                'sku' => 'TRC-BP-SHK22',
                'price' => 479000,
                'description' => 'Tas ransel kasual modern dengan roll-top style dan kompartemen laptop empuk.',
            ],
            [
                'name' => 'Hamura',
                'category' => 'Waistbag',
                'sku' => 'TRC-WB-HMR',
                'price' => 189000,
                'description' => 'Tas pinggang compact untuk mobilitas cepat tanpa beban.',
            ],
        ];

        $createdProducts = [];
        foreach ($productsData as $data) {
            $createdProducts[$data['name']] = Product::firstOrCreate(
                ['name' => $data['name']],
                $data
            );
        }

        // Backfill existing KOLs
        $kols = Kol::all();
        foreach ($kols as $kol) {
            $personaIds = [];
            $productIds = [];

            $nameLower = strtolower($kol->name);

            if (str_contains($nameLower, 'den dimas') || str_contains($nameLower, 'bubur ayam')) {
                $personaIds[] = $createdPersonas['Motovlog & Automotive']->id;
                $personaIds[] = $createdPersonas['Daily Commuter']->id;
                $productIds[] = $createdProducts['Metro Ride 20L']->id;
                $productIds[] = $createdProducts['Aichi']->id;
            } elseif (str_contains($nameLower, 'shitlicious') || str_contains($nameLower, 'alitt')) {
                $personaIds[] = $createdPersonas['Motovlog & Automotive']->id;
                $personaIds[] = $createdPersonas['Conversation Starter & Media']->id;
                $productIds[] = $createdProducts['Gaesa']->id;
                $productIds[] = $createdProducts['Metro Ride 20L']->id;
            } elseif (str_contains($nameLower, 'leonard') || str_contains($nameLower, 'adrian')) {
                $personaIds[] = $createdPersonas['Daily Commuter']->id;
                $personaIds[] = $createdPersonas['Urban Streetwear & OOTD']->id;
                $productIds[] = $createdProducts['Gaesa']->id;
                $productIds[] = $createdProducts['Aichi']->id;
            } elseif (str_contains($nameLower, 'masrang')) {
                $personaIds[] = $createdPersonas['Motovlog & Automotive']->id;
                $productIds[] = $createdProducts['Metro Ride 20L']->id;
            } elseif (str_contains($nameLower, 'budi traveler')) {
                $personaIds[] = $createdPersonas['Outdoor & Travel Explorer']->id;
                $productIds[] = $createdProducts['Kanzaki 30L']->id;
            } elseif (str_contains($nameLower, 'mamank kuliner')) {
                $personaIds[] = $createdPersonas['Conversation Starter & Media']->id;
                $productIds[] = $createdProducts['Takahiro']->id;
            }

            if (!empty($personaIds)) {
                $kol->personas()->syncWithoutDetaching($personaIds);
            }
            if (!empty($productIds)) {
                $kol->products()->syncWithoutDetaching($productIds);
            }
        }
    }
}

