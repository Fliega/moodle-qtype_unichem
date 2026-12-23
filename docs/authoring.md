# Authoring questions

Reference for the visual editor and random variants.

## Creating a question

1. Create a question of the type *Chemistry*. It starts with a working example.
2. *Templates* shows examples for every kind of task, with search. Choose one, or change *Kind of task* and add the
   required parts.
3. Change the values in the form. Tables can be edited like a spreadsheet, and structures, arrows and complexes are
   drawn. The line above the editor tells whether the task has problems, and where.
4. *Preview* shows the task and the right answers. *Undo the last change* takes back up to 50 changes, also a replaced
   task.

*Task as JSON* shows the same task as text, to copy it to other questions or to write it with other tools. [Task
definitions](definitions.md) describes this format; the forms use the same properties.

## Random variants

The field *Rules for random variants* is empty for questions that are the same for all students. Otherwise it holds
JSON:

```json
{
    "variants": 20,
    "parameters": {
        "acid": {"values": [
            {"formula": "CH3COOH", "ka": 1.8e-5},
            {"formula": "HCOOH", "ka": 1.8e-4}
        ]},
        "c": {"min": 0.1, "max": 0.5, "step": 0.05}
    },
    "calculated": {
        "x": "(-acid.ka + sqrt(acid.ka^2 + 4*acid.ka*c)) / 2",
        "ph": "-log(x)"
    },
    "conditions": ["x < 0.05*c"]
}
```

| Property | Meaning |
| --- | --- |
| `variants` | Number of variants, 1 to 100, 20 by default. There are fewer if there are not enough different combinations. |
| `parameters` | Values to draw: a range with `min`, `max` and `step`, or a list of `values`. A list has numbers, texts such as SMILES, or sets of values that belong together. |
| `calculated` | Values that follow from others. Each can use the ones before it. |
| `conditions` | Comparisons with `<`, `>`, `<=`, `>=`, `=` or `!=` that a combination must meet |

Calculations have `+ - * / ^`, brackets and the functions `sqrt`, `exp`, `ln`, `log` (base 10), `abs`, `round`, `min`
and `max`. Combinations without a result, as in a division by zero, are left out. The product of a reaction is written
as `"ketone": {"reaction": "pcc", "of": "alcohol"}`, with the reactions of [mechanisms and
syntheses](definitions.md#mechanisms-and-syntheses).

Placeholders show where the values go, in the definition, the question text, the general feedback and the hints:

| Placeholder | Result |
| --- | --- |
| `{{c}}` | The value. Alone in quotes, as in `"concentration": "{{c}}"`, it counts as a number. |
| `{{c:3}}` | With 3 significant figures, for `expected` values with `sigfigs` |
| `{{ph:.2}}` | With 2 decimal places |
| `{{acid.ka}}` | A property of a set |
| `{{acid.formula:formula}}` | As a chemical formula; only needed in texts |

*Show 5 variants with right answers* shows them before saving. The same rules always give the same variants. All
variants must have the same answer fields; the form checks every one of them.

An attempt keeps its values. After a correction, it can be graded again with the new version if that has the same
parameters. In a list of sets, the first property tells which set belongs to the attempt, so its other properties can be
corrected.
