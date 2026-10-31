# M5: where `backend/` came from

## Source
- Repository: `BIG-EEEE/KMD-Agency` (private; GitHub account BIG-EEEE), branch `master`.
- Snapshot taken: 2026-10-29, commit `257294d` ("fix(db): wait out 'Too many connections' instead of answering 500"). The M0 audit read commit `a3623fd`; the snapshot is 3 or more commits newer, so M0 facts were re-checked where they matter to M5.
- Method: `git archive HEAD` of a read-only clone into a scratch folder, extracted into `backend/`. The original repository was not modified and no database, `.env` or production data was read.
- Not copied: `design-reference/` (KMD design images), `docs/manual/` (KMD user manual and PDF), `public/images/` (KMD marketing images, marquee, service photos, Hostinger badges and a photograph of a named person), the KMD README, CHANGELOG, RELEASE notes and `M0-ARCHITECTURE.md`. Nothing from `vendor/`, `node_modules/`, `.env`, logs, uploads or dumps existed in the tracked tree.

## Authorisation
The repository carries **no LICENSE file**; its `composer.json` says `MIT`, which is the unmodified Laravel skeleton default and not a statement about the KMD code. The owner of the NexxBuild project (GitHub `Prince20200`) **confirmed in chat on 2026-10-29 that they own KMD Agency and authorise NexxBuild to copy and modify its source.** This note records that confirmation. If the repository is in fact owned by another person or company, stop and obtain written permission before the backend is deployed or shared.

The `BIG-EEEE` account shows the NexxBuild owner has read and push access but not admin rights on the repository. That is consistent with an owner who uses a second account; it is recorded here only so the question can be closed with a written statement if anyone asks.

## Rules kept
- Never modify the KMD or Afrimall repositories. Never touch KMD's production database.
- The NexxBuild backend has its own `.env`, application key, database and storage. No KMD data is imported.
- KMD marketing material, a real person's photograph and KMD client information are not part of the snapshot.

## Afrimall
Used only as a read-only reference for admin layout ideas (tables, command search, block editing). No Afrimall model, migration or workflow was copied.
