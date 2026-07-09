<?php
/**
 * Flight Seat Map – Static seat layout for flight booking simulator
 * BC-RESERVA – GDS Booking Simulator
 *
 * Provides fallback seat map data when FlightSeat has no data. Seat types with prices:
 * Premium, Standard Plus, Standard, Not Available.
 */

class FlightSeatMap
{
    /** Seat type keys */
    const TYPE_PREMIUM = 'premium';
    const TYPE_STANDARD_PLUS = 'standard_plus';
    const TYPE_STANDARD = 'standard';
    const TYPE_NOT_AVAILABLE = 'not_available';
    const TYPE_PWD = 'pwd';
    const TYPE_BASSINET = 'bassinet';

    /** Seat type prices in PHP */
    public static $prices = [
        self::TYPE_PREMIUM => 560.00,
        self::TYPE_STANDARD_PLUS => 392.00,
        self::TYPE_STANDARD => 308.00,
        self::TYPE_NOT_AVAILABLE => 0,
        self::TYPE_PWD => 308.00,
        self::TYPE_BASSINET => 392.00,
    ];

    /** Rows that are exit rows (adult only) */
    public static $exitRows = [1, 12];

    /** Row that has lavatory indicators (above row 1) */
    public static $lavatoryAtRow = 1;

    /** Bassinet row (visual indicator) */
    public static $bassinetRow = 4;

    /** PWD seat IDs (visual indicator) */
    public static $pwdSeats = ['3A'];

    /**
     * Build full seat map: 20 rows, columns A–F (fallback when FlightSeat has no data).
     *
     * @return array[] List of seat definitions
     */
    public static function getSeatMap()
    {
        $cols = ['A', 'B', 'C', 'D', 'E', 'F'];
        $seats = [];
        $occupied = self::getOccupiedSeats();

        for ($row = 1; $row <= 20; $row++) {
            foreach ($cols as $col) {
                $id = $row . $col;
                $isExitRow = in_array($row, self::$exitRows, true);
                $isPwd = in_array($id, self::$pwdSeats, true);
                $isBassinet = ($row === self::$bassinetRow && in_array($col, ['D', 'E'], true));

                $type = self::getSeatTypeForPosition($row, $col, $isPwd, $isBassinet);
                $price = self::$prices[$type] ?? 0;
                $status = isset($occupied[$id]) ? $occupied[$id] : 'available';

                $seats[] = [
                    'id' => $id,
                    'row' => $row,
                    'col' => $col,
                    'type' => $type,
                    'price' => (float) $price,
                    'status' => $status,
                    'is_exit_row' => $isExitRow,
                    'is_pwd' => $isPwd,
                    'is_bassinet' => $isBassinet,
                ];
            }
        }

        return $seats;
    }

    /**
     * Assign type by row only: Premium (front), Standard Plus (middle), Standard (last).
     * Matches FlightSeat layout: rows 1–3 Premium, 4–9 Standard Plus, 10+ Standard.
     */
    protected static function getSeatTypeForPosition($row, $col, $isPwd, $isBassinet)
    {
        if ($isPwd) {
            return self::TYPE_PWD;
        }
        if ($isBassinet) {
            return self::TYPE_BASSINET;
        }
        if ($row <= 3) {
            return self::TYPE_PREMIUM;
        }
        if ($row <= 9) {
            return self::TYPE_STANDARD_PLUS;
        }
        return self::TYPE_STANDARD;
    }

    /**
     * Static list of occupied seat IDs for simulation.
     *
     * @return array
     */
    protected static function getOccupiedSeats()
    {
        return [
            '1A' => 'occupied', '1B' => 'occupied', '1D' => 'occupied', '1E' => 'occupied', '1F' => 'occupied',
            '2C' => 'occupied', '2D' => 'occupied', '2F' => 'occupied',
            '3B' => 'occupied', '3C' => 'occupied', '3E' => 'occupied', '3F' => 'occupied',
            '5A' => 'occupied', '5B' => 'occupied', '5C' => 'occupied', '5D' => 'occupied', '5E' => 'occupied', '5F' => 'occupied',
            '6A' => 'occupied', '6B' => 'occupied', '6C' => 'occupied', '6D' => 'occupied', '6E' => 'occupied', '6F' => 'occupied',
            '7A' => 'occupied', '7B' => 'occupied', '7C' => 'occupied', '7D' => 'occupied', '7E' => 'occupied', '7F' => 'occupied',
            '10A' => 'occupied', '10B' => 'occupied', '10D' => 'occupied', '10E' => 'occupied',
            '11C' => 'occupied', '11F' => 'occupied',
            '12A' => 'occupied', '12B' => 'occupied', '12D' => 'occupied', '12E' => 'occupied', '12F' => 'occupied',
        ];
    }

    /**
     * Return seat map as JSON for front-end.
     *
     * @return string
     */
    public static function getSeatMapJson()
    {
        return json_encode(self::getSeatMap());
    }

    /**
     * Legend config for UI: label, color class, price (Premium, Standard Plus, Standard).
     * Use for flights that have only Economy cabin (all seat types selectable with fees).
     *
     * @return array
     */
    public static function getLegend()
    {
        return [
            'seat_types' => [
                ['key' => self::TYPE_PREMIUM, 'label' => 'Premium seat', 'color' => 'bg-amber-400', 'price' => self::$prices[self::TYPE_PREMIUM]],
                ['key' => self::TYPE_STANDARD_PLUS, 'label' => 'Standard Plus seat', 'color' => 'bg-[#800000] text-white', 'price' => self::$prices[self::TYPE_STANDARD_PLUS]],
                ['key' => self::TYPE_STANDARD, 'label' => 'Standard seat', 'color' => 'bg-sky-300', 'price' => self::$prices[self::TYPE_STANDARD]],
                ['key' => self::TYPE_NOT_AVAILABLE, 'label' => 'Not available', 'color' => 'bg-gray-400', 'price' => 0],
            ],
            'icons' => [
                ['key' => 'occupied', 'label' => 'Occupied', 'icon' => 'person', 'color' => 'bg-indigo-800'],
                ['key' => 'occupied_infant', 'label' => 'Occupied by an infant', 'icon' => 'person_infant', 'color' => 'bg-indigo-800'],
                ['key' => 'bassinet', 'label' => 'Baby bassinet', 'icon' => 'bassinet', 'color' => 'bg-transparent'],
                ['key' => 'pwd', 'label' => 'Reserved for PWD', 'icon' => 'accessible', 'color' => 'bg-transparent'],
                ['key' => 'lavatory', 'label' => 'Lavatory', 'icon' => 'wc', 'color' => 'bg-transparent'],
                ['key' => 'exit', 'label' => 'Emergency exit', 'icon' => 'exit', 'color' => 'bg-transparent'],
            ],
        ];
    }

    /**
     * Legend for multi-cabin flights: by cabin (Economy = Standard + fee, Premium Economy = Standard Plus included, Business/First = Premium included).
     * Same keys/colors as seat types so the map still works; labels show cabin and fee/included.
     *
     * @return array Same structure as getLegend()
     */
    public static function getLegendForMultiCabin()
    {
        return [
            'seat_types' => [
                ['key' => self::TYPE_STANDARD, 'label' => 'Economy (Standard)', 'color' => 'bg-sky-300', 'price' => self::$prices[self::TYPE_STANDARD]],
                ['key' => self::TYPE_STANDARD_PLUS, 'label' => 'Premium Economy (Standard Plus)', 'color' => 'bg-[#800000] text-white', 'price' => 0],
                ['key' => self::TYPE_PREMIUM, 'label' => 'Business / First (Premium)', 'color' => 'bg-amber-400', 'price' => 0],
                ['key' => self::TYPE_NOT_AVAILABLE, 'label' => 'Not available', 'color' => 'bg-gray-400', 'price' => 0],
            ],
            'icons' => [
                ['key' => 'occupied', 'label' => 'Occupied', 'icon' => 'person', 'color' => 'bg-indigo-800'],
                ['key' => 'occupied_infant', 'label' => 'Occupied by an infant', 'icon' => 'person_infant', 'color' => 'bg-indigo-800'],
                ['key' => 'bassinet', 'label' => 'Baby bassinet', 'icon' => 'bassinet', 'color' => 'bg-transparent'],
                ['key' => 'pwd', 'label' => 'Reserved for PWD', 'icon' => 'accessible', 'color' => 'bg-transparent'],
                ['key' => 'lavatory', 'label' => 'Lavatory', 'icon' => 'wc', 'color' => 'bg-transparent'],
                ['key' => 'exit', 'label' => 'Emergency exit', 'icon' => 'exit', 'color' => 'bg-transparent'],
            ],
        ];
    }
}
