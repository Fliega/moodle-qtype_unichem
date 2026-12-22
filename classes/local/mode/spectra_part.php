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

namespace qtype_unichem\local\mode;

/**
 * Spectra whose peaks are assigned to the atoms of a structure, or that only give information.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class spectra_part extends part_base {
    /** @var int Largest number of spectra. */
    private const MAX_SPECTRA = 6;

    /** @var spectrum[] Spectra. */
    private readonly array $spectra;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see spectra_part::validate()}.
     * @param settings $settings Grading settings.
     */
    public function __construct(array $data, settings $settings) {
        parent::__construct($data, $settings);
        $this->spectra = array_map(
            static fn(array $spectrum, int $index): spectrum => new spectrum($spectrum, $index + 1, $settings),
            $data,
            array_keys($data)
        );
    }

    #[\Override]
    public static function validate(mixed $data): array {
        if (!is_array($data) || !$data || !array_is_list($data) || count($data) > self::MAX_SPECTRA) {
            return [get_string('errorspectra', 'qtype_unichem', self::MAX_SPECTRA)];
        }
        $errors = [];
        foreach ($data as $index => $spectrum) {
            $error = spectrum_validator::validate($spectrum);
            if ($error !== '') {
                $errors[] = get_string('errorspectrum', 'qtype_unichem', ['number' => $index + 1, 'error' => $error]);
            }
        }
        return $errors;
    }

    #[\Override]
    public function get_type(): string {
        return 'spectra';
    }

    /**
     * Do something with every peak that students assign.
     *
     * @param callable $get Function that gets the spectrum, the letter and the peak, and returns a key and a value.
     * @return array Values by their keys.
     */
    private function map(callable $get): array {
        $values = [];
        foreach ($this->spectra as $spectrum) {
            foreach ($spectrum->get_asked() as $letter => $peak) {
                [$key, $value] = $get($spectrum, (string)$letter, $peak);
                $values[$key] = $value;
            }
        }
        return $values;
    }

    #[\Override]
    public function get_correct_response(): array {
        return $this->map(static fn(spectrum $spectrum, string $letter, peak $peak): array =>
            [$peak->get_field(), $spectrum->get_picker()->write($peak->get_atoms())]);
    }

    #[\Override]
    public function get_field_names(): array {
        return array_keys($this->map(static fn(spectrum $spectrum, string $letter, peak $peak): array =>
            [$peak->get_field(), true]));
    }

    #[\Override]
    public function grade(array $response): array {
        return $this->map(static fn(spectrum $spectrum, string $letter, peak $peak): array =>
            [$peak->get_id(), $spectrum->grade($letter, $peak, self::read($response, $peak->get_field()))]);
    }

    #[\Override]
    public function get_validation_error(array $response): string {
        $check = static function (spectrum $spectrum, string $letter, peak $peak) use ($response): array {
            $answer = self::read($response, $peak->get_field());
            $isreadable = $answer === '' || $spectrum->get_picker()->parse($answer) !== null;
            return [$peak->get_field(), $isreadable ? '' : $spectrum->get_label($letter, $peak)];
        };
        $unreadable = array_filter($this->map($check));
        if ($unreadable) {
            return get_string('pleasecorrectatoms', 'qtype_unichem', implode('; ', $unreadable));
        }
        return self::is_filled($response, $this->get_field_names()) ? '' : get_string('pleasefillall', 'qtype_unichem');
    }

    #[\Override]
    public function export_task(): array {
        return ['spectra' => array_map(static fn(spectrum $spectrum): array => $spectrum->export_task(), $this->spectra)];
    }

    #[\Override]
    public function get_feedback(): array {
        return $this->map(static fn(spectrum $spectrum, string $letter, peak $peak): array =>
            [$peak->get_id(), $peak->get_feedback()]);
    }

    #[\Override]
    public function export_key(): array {
        return array_values($this->map(static fn(spectrum $spectrum, string $letter, peak $peak): array => [
            $peak->get_id(),
            [
                'id' => $peak->get_id(),
                'label' => $spectrum->get_label($letter, $peak),
                'answer' => $spectrum->get_picker()->write($peak->get_atoms()),
                'isformula' => false,
            ],
        ]));
    }

    #[\Override]
    public function get_outcomes(): array {
        $outcomes = [];
        foreach ([verdict::CORRECT, verdict::PARTIAL, verdict::ATOMS, verdict::NOATOMS, verdict::UNUSABLE] as $verdict) {
            $outcomes[$verdict->value] = $verdict;
        }
        return $this->map(static fn(spectrum $spectrum, string $letter, peak $peak): array => [$peak->get_id(), $outcomes]);
    }
}
