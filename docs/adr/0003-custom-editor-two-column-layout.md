# Custom editor with two-column layout for field editing

![Forms container in the Admin UI](/screenshots/forms-container.png)

Field editing in the Ibexa Admin UI is driven by flat, position-ordered
field definitions (up to 84 fields for `input`), with no grouping, columns,
or conditional visibility, and the bundle ships no JS/CSS. We will build a
custom editor as the target — a bigger main column for the minimal,
most-common field attributes and a smaller sidebar column with
`<details>`/`<summary>` blocks (Validation, HTML attributes, Accessibility,
Advanced) for everything else, with JS hiding irrelevant groups while
preserving their values and `localStorage` remembering open/closed state —
while shipping a native-only interim (reordering and relabelling field
definitions) first. A native-only plan was rejected because it cannot
provide columns, collapsibles, or conditional hiding; tabs were rejected
because they hide the common fields behind a click. The full ARIA block is
kept in the editor, but native HTML attributes take precedence over their
`aria-*` twins at render time (see `docs/form-field-grouping-plan.md` §5).
