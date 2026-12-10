# N.E.X.U.S. Agora

Formal decisions of a HumHub space ("community"), ported 1:1 from the rules of the N.E.X.U.S. OneApp
(liquid democracy): proposals go Draft → Discussion → Voting (fixed 7 days, fixed 50 % quorum) → Decided → Archived,
or Withdrawn. Votes are transparent inside the space, the history is append-only, and every result is written once
into an immutable decision record (SHA-256 chained per space).

Status values, voting modes, result reasons and event types are kept in English exactly as in the OneApp so a later
migration stays simple. All times are stored in UTC.

## Stages
1. Proposals, yes/no/abstain, history, notifications (this version)
2. Single choice with automatic run-off
3. Vote delegation (per proposal, not transitive)
4. Vouches ("met in person") and the vouch requirement
5. Help texts and all portal languages

## Settings (`common.php`, optional)
```php
'modules' => ['nexus-agora' => [
    'keineStimme' => [29],   // accounts that are never eligible (e.g. an AI assistant that is a space member)
    'kreisFuerAlle' => 4,    // space used for cross-community votes (hint shown on every Agora page)
]]
```

Enable per space (Space → Settings → Modules). Notifications use their own category with e-mail off by default.
