# Roadmap

_Bold items are features needed for the MVP._

## Basic Frontend Design

- [x] Style/script assets
- [x] First stylesheet
- [x] Breadcrumbs
- [ ] Lane structure setup view - dedicated view for board setup instead of board detail page
- [ ] **Explain the most important and complicated features: speed factor, risk levels, shield etc.** -> Explanation should be categorized into: How it works, what the idea of it is and an example

## Preset Editor

- [x] General YAML structure
- [x] Default lanes
- [x] First preset
- [x] Default tasks
- [ ] More presets, selectable
- [ ] Make preset from current setup
- [ ] Preset editor: import and export function

## Boards

- [x] Make it pretty
- [ ] Make it account specific
- [ ] Selectable presets
- [x] Replace board detail page with the playfield view
- [x] Keep setup/editing available without dominating the board page

## Board Functionality

- [x] Add/edit/remove lanes
- [x] Add/edit/remove tasks
- [ ] Move tasks between lanes
- [ ] Spawn active task instances from task schedules
- [x] Shooting tasks
- [ ] Auto shooting with vacation mode

## Game Mechanics

- [ ] Define task instance model
- [x] Calculate invader position from spawn time and base time
- [ ] **Enforce shield blocking rules** -> tasks that block other tasks cannot be next to each other
- [x] Define green base behavior: respawn without interrupting the board
- [x] Define yellow base behavior: strong highlight at the base
- [x] Escalate yellow tasks to red behavior after 10% extra lifetime at the base
- [ ] **Reset escalated yellow tasks back to yellow behavior after completion**
- [x] Define red base behavior: blocking focus state until completion
- [x] Implement red focus order: earliest base reach first, exact tie newest task first
- [x] Immediately show the next waiting red task after the focused task is completed
- [ ] Track completed shots/task completions
- [ ] Preserve completion history instead of deleting completed tasks

## Stats

- [ ] Track how often each task is completed
- [ ] Track completion history over time
- [ ] Add basic stats board
- [ ] Show task completion frequency
- [ ] Show long-term progress per board

## Pixel Editor

- [ ] Build basic sprite editor
- [ ] Save sprites
- [ ] Assign sprites to tasks
- [ ] Show task sprites on the board

## Task Details

- [ ] **Add task descriptions**
- [ ] Support checklist-style task instructions
- [x] Show risk level visually
- [ ] **Show shield state visually** -> The shield should be very visible and look like a halo around the task
- [ ] Show next spawn/base timing
- [x] Open task details/editing from a playfield task tile
- [ ] **Tasks move in real time**
- [x] **Task completion time shows in readable format**

## Board Experience

- [x] Render tasks as invaders
- [x] Render lanes as vertical playfield columns
- [x] Show base/progress per lane
- [x] Position tasks by elapsed spawn-to-base percentage
- [ ] Show blocked tasks behind shielded tasks
- [ ] Add compact board header with breadcrumb, title, expandable description, and add-lane action
- [ ] Show upcoming tasks per lane
- [ ] Make upcoming task sections hideable per lane
- [x] Render risk level through task tile borders
- [x] Render shield state through an additional tile marker or border
- [x] Handle overlapping tasks in the same lane
- [x] Add popup/detail widget for overlapped task stacks
- [x] Add red-task focus state that hides the rest of the board
- [x] Add empty states for lanes and boards
- [ ] Add confirmation for destructive actions
- [ ] Use history to show notifications (i.e. missed green and yellow tasks, escalated tasks)

## Task Overview

- [ ] Add separate task overview page
- [ ] Show disabled tasks
- [ ] Show finished tasks
- [ ] Show inactive or non-respawning tasks
- [ ] Link from the playfield to task overview

## Wording And Language

- [ ] **Implement casual English wording** -> This milestone implies not only that casual English is implemented, but also that the other wordings can be implemented into the existing structure.
- [ ] Implement gamified English wording
- [ ] Implement casual German wording
- [ ] Implement gamified German wording
- [ ] Add tone switch: casual/gamified
- [ ] Add locale switch: English/German
- [ ] Allow small board presentation differences between casual and gamified tone

## Accounts

- [ ] Ensure standard Symfony login
- [ ] Rights system: multiple users can see/edit one board

## Deployment

- [ ] **First prototype hosted on Raspberry Pi**
- [ ] Viewable on `https://nilsbaczynski.de/`
- [ ] Figure out deployment

## Developer Experience

- [ ] Add fixture command for local demo data
- [ ] Add development-only fast-forward time feature
- [x] Document local development commands
- [x] Add CI status notes to README
- [ ] Add roadmap/vision links to README

## Data Safety

- [ ] Add backup/export for boards
- [ ] Add import for boards
- [ ] Add delete confirmation flows

## Tutorial

- [ ] Plan how the system will work
- [ ] Plan what to explain
- [ ] Write explanation texts
