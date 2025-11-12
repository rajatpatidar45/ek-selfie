<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StatsExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        $rows = collect();

        // CAMERA → PORTRAIT
        if (isset($this->data['camera']['portrait']['players'])) {
            foreach ($this->data['camera']['portrait']['players'] as $name => $player) {
                $rows->push([
                    'type' => 'camera',
                    'camera_type' => 'portrait',
                    'hand_type' => null,
                    'player_name' => $name,
                    'player_id' => $player['player_id'],
                    'count' => $player['count'],
                    'media_type' => $player['media_types'],
                    'filter_name' => null,
                ]);
            }
        }

        // CAMERA → SELFIE LEFT
        if (isset($this->data['camera']['selfie']['left']['players'])) {
            foreach ($this->data['camera']['selfie']['left']['players'] as $name => $player) {
                $rows->push([
                    'type' => 'camera',
                    'camera_type' => 'selfie',
                    'hand_type' => 'left',
                    'player_name' => $name,
                    'player_id' => $player['player_id'],
                    'count' => $player['count'],
                    'media_type' => $player['media_types'],
                    'filter_name' => null,
                ]);
            }
        }

        // CAMERA → SELFIE RIGHT
        if (isset($this->data['camera']['selfie']['right']['players'])) {
            foreach ($this->data['camera']['selfie']['right']['players'] as $name => $player) {
                $rows->push([
                    'type' => 'camera',
                    'camera_type' => 'selfie',
                    'hand_type' => 'right',
                    'player_name' => $name,
                    'player_id' => $player['player_id'],
                    'count' => $player['count'],
                    'media_type' => $player['media_types'],
                    'filter_name' => null,
                ]);
            }
        }

        // FILTERS
        if (isset($this->data['filter']['filters'])) {
            foreach ($this->data['filter']['filters'] as $filterName => $count) {
                $rows->push([
                    'type' => 'filter',
                    'camera_type' => null,
                    'hand_type' => null,
                    'player_name' => null,
                    'player_id' => null,
                    'count' => $count,
                    'media_type' => null,
                    'filter_name' => $filterName,
                ]);
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Type',
            'Camera Type',
            'Hand Type',
            'Player Name',
            'Player ID',
            'Count',
            'Total Combination',
            'Filter Name',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setWidth(15);  // type
        $sheet->getColumnDimension('B')->setWidth(15);  // camera_type
        $sheet->getColumnDimension('C')->setWidth(15);  // hand_type
        $sheet->getColumnDimension('D')->setWidth(15);  // player_name
        $sheet->getColumnDimension('E')->setWidth(15);  // player_id
        $sheet->getColumnDimension('F')->setWidth(15);  // count
        $sheet->getColumnDimension('G')->setWidth(15);  // media_type
        $sheet->getColumnDimension('H')->setWidth(15);  // filter_name

        return [];
    }
}
