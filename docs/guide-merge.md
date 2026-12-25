# How to merge your work without losing anything

For every member of the team. The idea: bring `main` into **your branch** first, fix and test there, and only then merge your branch into `main`. That way `main` never breaks.

Replace `my-branch` with the name of your branch.

> There is no `develop` branch on GitHub at the moment, so this guide merges into `main`. If the team creates `develop`, use it in place of `main`.

## 1. Save your work

```bash
git switch my-branch
git status
git add path/to/file1 path/to/file2
git commit -m "feat(module): what you did"
git push -u origin my-branch
```

Read the `git status` list before `git add`: only add the files you meant to change. Once your work is pushed, it cannot be lost by the next steps.

## 2. Bring the latest `main` into your branch

```bash
git fetch origin
git merge origin/main
```

| Git says | What to do |
|---|---|
| `Already up to date.` | Nothing new in `main`: go to step 4 |
| A list of files, no error (an editor may open for the message: save and close it) | Merged: go to step 4 |
| `CONFLICT (content): Merge conflict in …` | Go to step 3 |

## 3. Resolve the conflicts

A conflict means two people changed the same lines. `git status` lists the files under « Unmerged paths ». In each one, Git shows both versions:

```text
  <<<<<<< HEAD
  your version
  =======
  the version from main
  >>>>>>> origin/main
```

1. Decide what the final text must be: yours, theirs, or **both**. If the other version is a teammate's work, ask them before removing it.
2. Delete the three marker lines (`<<<<<<<`, `=======`, `>>>>>>>`). VS Code has buttons for this: *Accept Current* (yours), *Accept Incoming* (from `main`), *Accept Both*.
3. Check that no marker is left, then finish the merge:

```bash
git diff --check
git add path/to/resolved-file
git commit --no-edit
```

Lost or not sure? `git merge --abort` cancels the merge and puts your branch back as it was before step 2.

### Files that often conflict

| File | How to resolve it |
|---|---|
| `.md` files | Usually keep **both** texts. In a table, keep every row once and only one header. In a numbered list (rules RM…, steps), renumber the duplicates. Then open the preview (VS Code: `Ctrl+Shift+V`) to check the tables and links |
| `schema.sql` | Keep the columns and tables of both sides; check the commas between the columns |
| `schema.sql`, « Données de test » (end of the file) | Keep the rows of both sides; check the commas and the final `;`. If your branch still has rows in `seed.sql`, move them here |
| `navbar.php`, sidebar, dashboard | Keep the links and counters of every module |
| `config.php` | Keep the version from `main`; your personal settings must not be committed |

## 4. Test before merging into `main`

1. **Database**: if the merge brought a new `migration_*.sql`, import it in phpMyAdmin (the order is in the [README](../README.md#-installation)). To restart from zero, import `schema.sql` (tables + demo data): **this erases all the data of your local database**.
2. Open the site: log in as admin and as farmer, open your module **and** the others.
3. Check that there is no PHP error on the pages and none in the console (`F12`).

Then send the result:

```bash
git push
```

## 5. Merge into `main` with a Pull Request

1. On GitHub: **Pull requests** → **New pull request** → base `main`, compare `my-branch`.
2. Write what changed, and which migration must be imported, if any.
3. Another member reviews it, then click **Merge pull request** → **Confirm merge**.
4. If GitHub says « This branch has conflicts », `main` has moved: redo steps 2 to 4.

## 6. After the merge

Everyone updates their computer:

```bash
git switch main
git pull
```

Then import the new `migration_*.sql` files, if any. Before starting something new, create a branch from the updated `main`:

```bash
git switch -c feature/my-new-work
```

## Never do this

- `git push --force`: it can erase your teammates' commits.
- `git reset --hard` with work that is not committed: it is lost.
- Copy a teammate's files over yours by hand, or accept one side everywhere without reading: this is how work disappears.
- Commit a file that still contains `<<<<<<<`.

## A problem after the merge?

Do not delete anything: every commit is still in the history. To undo a merge that is already in `main`, use the **Revert** button of the Pull Request on GitHub. It creates a new commit that cancels the merge, without rewriting the history. Tell the team first: to bring that work back later, you must revert the revert.
