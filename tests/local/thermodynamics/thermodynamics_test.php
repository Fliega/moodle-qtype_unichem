<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace qtype_unichem\local\thermodynamics;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(gas_path::class)]
#[CoversClass(phase_diagram::class)]
#[CoversClass(phase::class)]
/**
 * Tests for changes of ideal gases and for phase diagrams.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\thermodynamics\gas_path
 * @covers     \qtype_unichem\local\thermodynamics\phase_diagram
 * @covers     \qtype_unichem\local\thermodynamics\phase
 */
final class thermodynamics_test extends \basic_testcase {
    public function test_states(): void {
        $move = static fn(string $process, ?float $volume, ?float $pressure): ?array =>
            gas_path::move([10.0, 4.0], $process, $volume, $pressure, 1.5);
        $this->assertEqualsWithDelta([20.0, 2.0], $move('isothermal', 20.0, null), 1e-9);
        $this->assertEqualsWithDelta([20.0, 2.0], $move('isothermal', null, 2.0), 1e-9);
        $this->assertEqualsWithDelta([20.0, 4 / 2 ** (5 / 3)], $move('adiabatic', 20.0, null), 1e-9);
        $this->assertEqualsWithDelta([20.0, 4 / 2 ** (5 / 3)], $move('adiabatic', null, 4 / 2 ** (5 / 3)), 1e-9);
        $this->assertSame([5.0, 4.0], $move('isobaric', 5.0, null));
        $this->assertSame([10.0, 1.0], $move('isochoric', null, 1.0));
        $this->assertNull($move('isobaric', null, 1.0));
        $this->assertNull($move('isochoric', 5.0, null));
    }

    public function test_carnot_cycle(): void {
        // From 600 K to 300 K. The efficiency of the cycle is 1 - 300/600 for every gas.
        foreach ([1.5, 2.5] as $capacity) {
            $states = [[10.0, 5.0]];
            $states[] = gas_path::move($states[0], 'isothermal', 20.0, null, $capacity);
            $states[] = gas_path::move($states[1], 'adiabatic', 20.0 * 2 ** $capacity, null, $capacity);
            $states[] = gas_path::move($states[2], 'isothermal', 10.0 * 2 ** $capacity, null, $capacity);
            $end = gas_path::move($states[3], 'adiabatic', 10.0, null, $capacity);
            $this->assertEqualsWithDelta($states[0], $end, 1e-9);
            $path = new gas_path([...$states, $end], ['isothermal', 'adiabatic', 'isothermal', 'adiabatic'], $capacity);
            $this->assertTrue($path->is_closed());
            $this->assertEqualsWithDelta(0.5, $path->get_efficiency(), 1e-9);
            $this->assertEqualsWithDelta(5000 * log(2) / 2, $path->get_work(), 1e-6);
            $this->assertSame(0.0, $path->get_energy());
            $this->assertEqualsWithDelta($path->get_work(), $path->get_heat(), 1e-9);
        }
    }

    public function test_open_path(): void {
        $path = new gas_path([[10.0, 1.0], [20.0, 1.0]], ['isobaric'], 1.5);
        // Heat at constant pressure is 5/2 of p times the change of V, the internal energy 3/2 of it.
        $this->assertEqualsWithDelta([1000.0, 1500.0, 2500.0], [$path->get_work(), $path->get_energy(), $path->get_heat()], 1e-9);
        $this->assertNull($path->get_efficiency());
        $adiabatic = new gas_path([[10.0, 4.0], gas_path::move([10.0, 4.0], 'adiabatic', 20.0, null, 1.5)], ['adiabatic'], 1.5);
        $this->assertEqualsWithDelta(0.0, $adiabatic->get_heat(), 1e-9);
        // The same cycle the other way round needs work.
        $reverse = new gas_path([[1.0, 1.0], [1.0, 2.0], [2.0, 2.0], [2.0, 1.0], [1.0, 1.0]], [
            'isochoric', 'isobaric', 'isochoric', 'isobaric',
        ], 1.5);
        $this->assertEqualsWithDelta(100.0, $reverse->get_work(), 1e-9);
        $this->assertEqualsWithDelta(100 / 650, $reverse->get_efficiency(), 1e-9);
        $needs = $reverse->with([[1.0, 1.0], [2.0, 1.0], [2.0, 2.0], [1.0, 2.0], [1.0, 1.0]], [
            'isobaric', 'isochoric', 'isobaric', 'isochoric',
        ]);
        $this->assertEqualsWithDelta(-100.0, $needs->get_work(), 1e-9);
        $this->assertNull($needs->get_efficiency());
    }

    public function test_water(): void {
        $water = new phase_diagram([273.16, 0.00612], [647.1, 220.6], -135, 51.06, 373.12);
        $this->assertTrue($water->is_rising());
        $this->assertEqualsWithDelta(373.12, $water->get_vapour_temperature(1.01325), 1e-6);
        // Measured vapour pressures at 25 °C, 150 °C and 300 °C.
        foreach ([[298.15, 0.0317], [423.15, 4.76], [573.15, 85.9]] as [$temperature, $pressure]) {
            $this->assertEqualsWithDelta(1, $water->get_vapour_pressure($temperature) / $pressure, 0.08, "$temperature K");
        }
        $this->assertEqualsWithDelta(0.00612, $water->get_vapour_pressure(273.16), 1e-9);
        $this->assertEqualsWithDelta(220.6, $water->get_vapour_pressure(647.1), 1e-6);
        // Ice at -20 °C has a vapour pressure of 1.03 mbar.
        $this->assertEqualsWithDelta(0.00103, $water->get_vapour_pressure(253.15), 0.00003);
        $this->assertEqualsWithDelta(253.15, $water->get_vapour_temperature($water->get_vapour_pressure(253.15)), 1e-6);
        $phases = [
            [263, 1, phase::SOLID], [298, 1, phase::LIQUID], [400, 1, phase::GAS], [263, 0.0001, phase::GAS],
            [300, 0.001, phase::GAS], [700, 300, phase::SUPERCRITICAL], [700, 100, phase::GAS], [500, 500, phase::LIQUID],
            // High pressure melts ice.
            [270, 100, phase::SOLID], [270, 600, phase::LIQUID],
        ];
        foreach ($phases as [$temperature, $pressure, $phase]) {
            $this->assertSame($phase, $water->get_phase($temperature, $pressure), "$temperature K, $pressure bar");
        }
        $this->assertSame(['solid', 'liquid', 'gas', 'supercritical'], array_keys(phase::get_names()));
    }

    public function test_carbon_dioxide(): void {
        $dioxide = new phase_diagram([216.6, 5.18], [304.1, 73.8], 48, 25.2);
        $this->assertEqualsWithDelta(194.7, $dioxide->get_vapour_temperature(1.01325), 1.5);
        $this->assertSame(phase::GAS, $dioxide->get_phase(298, 1));
        $this->assertSame(phase::LIQUID, $dioxide->get_phase(290, 70));
        // High pressure freezes the liquid.
        $this->assertSame(phase::SOLID, $dioxide->get_phase(220, 400));
    }
}
