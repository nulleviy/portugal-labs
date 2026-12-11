<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            return;
        }

        $ana = User::firstOrCreate(['email' => 'ana@portugal.test'], [
            'name' => 'Ана', 'username' => 'ana', 'password' => 'PortugalDemo2026!',
        ]);
        $rui = User::firstOrCreate(['email' => 'rui@portugal.test'], [
            'name' => 'Руй', 'username' => 'rui', 'password' => 'PortugalDemo2026!',
        ]);
        $marta = User::firstOrCreate(['email' => 'marta@portugal.test'], [
            'name' => 'Марта', 'username' => 'marta', 'password' => 'PortugalDemo2026!',
        ]);
        if ($marta->wasRecentlyCreated) {
            $marta->is_admin = true;
            $marta->save();
        }
        $owners = [$ana, $rui, $ana, $rui, $marta];
        $legacyId = User::where('username', 'legacy-cities')->value('id');

        $cities = [
            [
                'name' => 'Лиссабон',
                'summary' => 'Столица Португалии с холмами, историческими кварталами и знаменитыми жёлтыми трамваями.',
                'description' => "Лиссабон - столица и крупнейший город Португалии. Он расположен у устья реки Тежу и известен холмистым рельефом, историческими кварталами и трамвайными маршрутами.\n\nСтолица Португалии\nРасположен на реке Тежу\nИзвестен районами Алфама и Белен\n\nОбратите внимание на сочетание старой городской застройки, набережной и традиционных трамваев.",
                'image_path' => 'cities/lisbon.jpg',
            ],
            [
                'name' => 'Порту',
                'summary' => 'Город на берегах Дору, известный районом Рибейра, мостами и традициями портвейна.',
                'description' => "Порту находится на севере страны на реке Дору. Исторический центр города связан с районом Рибейра, мостами через реку и многолетними традициями производства портвейна.\n\nСевер Португалии\nРека Дору\nИсторический район Рибейра\n\nНазвание портвейна связано именно с Порту и районом винных погребов на противоположном берегу Дору.",
                'image_path' => 'cities/porto.jpg',
            ],
            [
                'name' => 'Синтра',
                'summary' => 'Зелёный город среди холмов, знаменитый дворцами, садами и яркой романтической архитектурой.',
                'description' => "Синтра расположена недалеко от Лиссабона среди покрытых зеленью холмов. Город известен дворцами и усадьбами, в которых смешиваются романтические и исторические архитектурные стили.\n\nГород среди холмов\nДворцовая архитектура\nПопулярное направление рядом с Лиссабоном\n\nОдин из самых узнаваемых объектов Синтры - яркий дворец Пена, расположенный высоко над городом.",
                'image_path' => 'cities/sintra.jpg',
            ],
            [
                'name' => 'Коимбра',
                'summary' => 'Один из старейших университетских центров Европы с историческим ядром на берегу реки Мондегу.',
                'description' => "Коимбра - исторический университетский город в центральной части Португалии. Старые кварталы поднимаются от реки Мондегу к университетскому комплексу на вершине холма.\n\nЦентральная Португалия\nРека Мондегу\nСтаринная университетская традиция\n\nГород особенно известен университетской средой и историческими зданиями, расположенными в верхней части Коимбры.",
                'image_path' => 'cities/coimbra.jpg',
            ],
            [
                'name' => 'Фару',
                'summary' => 'Южный город региона Алгарве с уютным старым центром и природными ландшафтами Риа-Формоза.',
                'description' => "Фару - административный центр южного региона Алгарве. В городе есть старый центр, городская гавань и удобный доступ к природной зоне Риа-Формоза.\n\nРегион Алгарве\nЮг Португалии\nРядом природный парк Риа-Формоза\n\nФару удобно использовать как отправную точку для знакомства с южным побережьем Португалии.",
                'image_path' => 'cities/faro.jpg',
            ],
        ];

        $seedCities = City::withTrashed()->doesntExist();

        foreach ($cities as $index => $data) {
            $city = City::withTrashed()->where('image_path', $data['image_path'])->first();
            $ownerId = $owners[$index]->id;

            if (!$city && $seedCities) {
                $addedAt = now()->subDays(count($cities) - $index);
                City::withoutEvents(function () use ($data, $ownerId, $addedAt) {
                    $city = new City($data);
                    $city->user_id = $ownerId;
                    $city->created_at = $addedAt;
                    $city->save();
                });
            } elseif ($city && $city->user_id === $legacyId) {
                DB::table('cities')->where('id', $city->id)->update(['user_id' => $ownerId]);
            }
        }

        if ($legacyId) {
            $demoOwners = [$ana, $rui, $marta];
            $unassignedIds = DB::table('cities')->where('user_id', $legacyId)->orderBy('id')->pluck('id');
            foreach ($unassignedIds as $index => $id) {
                DB::table('cities')->where('id', $id)->update(['user_id' => $demoOwners[$index % 3]->id]);
            }
        }

        $ana->addFriend($rui);

        $lisbon = $ana->cities()->where('image_path', 'cities/lisbon.jpg')->first();
        if ($lisbon) {
            $lisbon->comments()->firstOrCreate([
                'user_id' => $rui->id, 'text' => 'Трамвай — мой любимый способ посмотреть Лиссабон.',
            ]);
            $lisbon->comments()->firstOrCreate([
                'user_id' => $marta->id, 'text' => 'От Белена удобно начать прогулку по набережной.',
            ]);
        }

        $porto = $rui->cities()->where('image_path', 'cities/porto.jpg')->first();
        if ($porto) {
            $porto->comments()->firstOrCreate([
                'user_id' => $ana->id, 'text' => 'Самый красивый вид на Рибейру открывается с моста.',
            ]);
        }
    }
}
