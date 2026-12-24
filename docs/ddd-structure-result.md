# DDD structure check result

Date: 2026-12-24 · Branch: main · Commit: 33cd56e
Command: `bash .claude/skills/ddd-structure/scripts/check.sh` · Exit code: 0

## Summary

| Rule | Description | Violations |
|---|---|---|
| D1 | Domain depends on Application/Infrastructure | 0 |
| D2 | Domain depends on a framework (Doctrine ORM/DBAL, Symfony, Gesdinet) | 0 |
| D3 | ORM attributes in Domain | 0 |
| D4 | Domain depends on legacy App\Contract | 0 |
| I1 | Doctrine adapter depends on Application | 0 |
| P1 | Inner layer depends on Presentation | 0 |
| A1 | Application uses the ORM directly | 0 |
| A2 | External adapter (DomCrawler/HttpClient) in Application | 0 |
| A3 | Application depends on Infrastructure | 0 |
| N1 | Repository naming/pairing | 0 |
| N2 | Entity without XML mapping | 0 |
| L1 | File in legacy location | 0 |
| **Total** | | **0** |

## Violations and recommended fixes

No violations.

## False positives

None.

## Recommendations

The structure is clean for every rule the script checks. The points below come from a manual look at the `use` lines. They break no script rule and are optional.

1. `Application/Exception/Validation/ValidationFailedException.php` imports HttpFoundation `Response` for the 422 code. The exception would be free of HTTP if the API layer chose the status, but this is a small point.
2. Application DTOs carry OpenApi, Nelmio and Serializer attributes. They describe the API output from inside Application. Moving them would mean separate response classes in Presentation, which is probably not worth it.
3. Application injects `Symfony\Bundle\SecurityBundle\Security` in Company, Dashboard, GrabLog, Note, Source and Vacancy (30 imports) to reach the current user, and uses `#[Autowire]` in 9 classes. Both are allowed outside Domain. A current-user port would make those handlers testable without the bundle.
4. The CMS client bundle is used by `Infrastructure/Cms` (contacts, FAQ, site menu, locale) and by Presentation (web controllers, Twig). Both are allowed. A `PageProvider` port was considered and left out: the controllers only hand the page to Twig.

What the check does not cover:

- D2 bans only Doctrine ORM/DBAL, Symfony (except Uid) and Gesdinet in Domain. Another library would pass.
- It matches names in the source text. It cannot see runtime service lookups, or logic that sits in the wrong layer without an import that shows it.
