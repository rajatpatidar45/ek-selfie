<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use App\Models\PlayerMediaCount;
use App\Models\Media;
use Illuminate\Support\Facades\DB;

class StatsExport implements FromCollection, WithHeadings, WithStyles
{
    protected $data;
    protected $mediaMap;
    protected $playerMediaCounts;
    protected $isKioskMode;
    protected $dateRange;
    protected $positionLabels = [
        1 => 'Portrait-Left-Standing',
        2 => 'Portrait-Right-Standing',
        3 => 'Portrait-Left-Sitting',
        4 => 'Portrait-Right-Sitting',
    ];

    public function __construct($data, bool $isKioskMode = false, ?string $dateRange = null)
    {
        $this->data = $data;
        $this->isKioskMode = $isKioskMode;
        $this->dateRange = $dateRange;
        $this->mediaMap = Media::pluck('name', 'id'); // [id => name]
        $countsQuery = PlayerMediaCount::where('is_kiosk_mode', $isKioskMode)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('media')
                    ->whereColumn('media.id', 'player_media_counts.media_id');
            });
        if ($dateRange) {
            [$startRaw, $endRaw] = explode('to', $dateRange);
            $start = \Carbon\Carbon::parse(trim($startRaw))->startOfDay();
            $end = \Carbon\Carbon::parse(trim($endRaw))->endOfDay();
            $countsQuery->whereBetween('created_at', [$start, $end]);
        }
        $this->playerMediaCounts = $countsQuery->get()->groupBy('player_id');
    }

    public function collection()
    {
        $rows = collect();

        // CAMERA → PORTRAIT
        if (isset($this->data['camera']['portrait']['players'])) {
            foreach ($this->data['camera']['portrait']['players'] as $name => $player) {
                $mediaNames = $this->getMediaNames($player['player_id'], 'portrait');
                $positionCounts = $this->getPositionCountsString($player['player_id']);
                $rows->push([
                    'type' => 'camera',
                    'camera_type' => 'portrait',
                    'hand_type' => null,
                    'player_name' => $name,
                    'player_id' => $player['player_id'],
                    'count' => $player['count'],
                    'media_type' => $player['media_types'],
                    'media_names' => $mediaNames,
                    'position_count' => $positionCounts,
                    'filter_name' => null,
                ]);
            }
        }

        // CAMERA → SELFIE LEFT
        if (isset($this->data['camera']['selfie']['left']['players'])) {
            foreach ($this->data['camera']['selfie']['left']['players'] as $name => $player) {
                $mediaNames = $this->getMediaNames($player['player_id'], 'left');
                $rows->push([
                    'type' => 'camera',
                    'camera_type' => 'selfie',
                    'hand_type' => 'left',
                    'player_name' => $name,
                    'player_id' => $player['player_id'],
                    'count' => $player['count'],
                    'media_type' => $player['media_types'],
                    'media_names' => $mediaNames,
                    'position_count' => '',
                    'filter_name' => null,
                ]);
            }
        }

        // CAMERA → SELFIE RIGHT
        if (isset($this->data['camera']['selfie']['right']['players'])) {
            foreach ($this->data['camera']['selfie']['right']['players'] as $name => $player) {
                $mediaNames = $this->getMediaNames($player['player_id'], 'right');
                $rows->push([
                    'type' => 'camera',
                    'camera_type' => 'selfie',
                    'hand_type' => 'right',
                    'player_name' => $name,
                    'player_id' => $player['player_id'],
                    'count' => $player['count'],
                    'media_type' => $player['media_types'],
                    'media_names' => $mediaNames,
                    'position_count' => '',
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
                    'media_names' => '',
                    'position_count' => '',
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
            'Combination Names',
            'Position Count',
            'Filter Name',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:J1')->getFont()->setBold(true);
        $sheet->getStyle('H:H')->getAlignment()->setWrapText(true);
        $sheet->getStyle('I:I')->getAlignment()->setWrapText(true);
        $sheet->getColumnDimension('A')->setWidth(15);
        $sheet->getColumnDimension('B')->setWidth(15);
        $sheet->getColumnDimension('C')->setWidth(15);
        $sheet->getColumnDimension('D')->setWidth(15);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(15);
        $sheet->getColumnDimension('G')->setWidth(15);
        $sheet->getColumnDimension('H')->setWidth(75); // Combination Names wider (~33% increase)
        $sheet->getColumnDimension('I')->setWidth(45);
        $sheet->getColumnDimension('J')->setWidth(15);

        return [];
    }

    private function getMediaNames($player_id, $type)
    {
        $records = $this->playerMediaCounts->get($player_id, collect())
            ->where('type', $type);

        if ($records->isEmpty()) {
            return '';
        }

        $mediaIds = $records->pluck('media_id')->unique();
        $mediaNames = $mediaIds->map(fn($id) => $this->mediaMap[$id] ?? 'Unknown');

        return implode("\n", $mediaNames->toArray());
    }

    private function getPositionCountsString($player_id): string
    {
        $records = $this->playerMediaCounts->get($player_id, collect())
            ->where('type', 'portrait');

        // $counts = $records->groupBy('position')->map->sum('count');
        $counts = $records->groupBy('position')->map->count();

        $lines = [];
        foreach ([1, 2, 3, 4] as $position) {
            $label = $this->positionLabels[$position] ?? (string) $position;
            $count = (int) ($counts[$position] ?? 0);
            $lines[] = $position . ' (' . $label . ')= ' . $count;
        }
        if (isset($counts[null])) {
            $lines[] = 'Unknown= ' . (int) $counts[null];
        }

        return implode("\n", $lines);
    }
}
