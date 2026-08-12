<?php 

namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Room;
use App\Models\RoomType;

class RoomsTableSeeder extends Seeder
{
    public function run(): void
    {
        // 1. S'assurer qu'un type de chambre "Climatisée" existe
        $roomType = RoomType::firstOrCreate(
            ['name' => 'Chambre Climatisée'],
            [
                'base_price' => 15000, // Ajustez selon vos tarifs en FCFA
                'description' => 'Chambre tout confort avec climatisation'
            ]
        );

        // 2. Insérer 10 chambres climatisées (Numéros 101 à 110 par exemple)
        for ($i = 101; $i <= 110; $i++) {
            Room::firstOrCreate(
                ['room_number' => (string)$i],
                [
                    'room_type_id' => $roomType->id,
                    'status' => 'available', // ou 'disponible' selon votre structure
                ]
            );
        }
    }
}