# FYP1 report: Chapter 3, Sections 3.4 to 3.6

Material for the FYP1 Progress Report (Methodology, system development project).

| Path | What it is |
|---|---|
| `FYP1_Methodology_3.4-3.6.docx` | Draft text for 3.4 Logical Design, 3.5 Database Design and 3.6 Prototype, with all figures and tables, plus an optional sprint table for 3.2 |
| `list_of_figures_and_tables.txt` | Captions for the List of Figures and List of Tables |
| `diagrams/png/` | Final diagrams (high resolution) |
| `diagrams/src/` | Diagram sources: PlantUML (`.puml`) for the ERD and activity diagrams; Python (`drawkit.py`) for the use case, DFD and architecture diagrams, which also write an editable `.drawio` file |
| `screenshots/` | Prototype screenshots (1366 x 820 viewport at 2x), taken with fictional demo data |
| `tools/` | Demo data seeder and screenshot script used for `screenshots/` |

## Rebuilding

Diagrams (from `diagrams/src/`):

```bash
java -jar plantuml.jar -tpng -o ../png erd.puml act_*.puml
python3 usecase.py && python3 dfd_context.py && python3 dfd_level1.py && python3 architecture.py
node render_svg.cjs ../png usecase.svg dfd_context.svg dfd_level1.svg architecture.svg
```

Screenshots (from the project root; this wipes the local database):

```bash
php artisan migrate:fresh --force && php docs/fyp1-methodology/tools/demo_seed.php
php artisan serve --port=8000
node docs/fyp1-methodology/tools/shoot.cjs out 2 hafiz@example.com 03_home=/home@965
```

Every demo account uses the password `password123`. Accounts: `hafiz` (team manager), `aiman` (player), `zulhilmi` (league organiser), `rizal` (referee) and `xiadmin` (administrator), each `<username>@example.com`.

Word document (from this folder; `SHOTS` optionally points to downscaled copies of the screenshots to keep the file small):

```bash
node build_docx.cjs
```
