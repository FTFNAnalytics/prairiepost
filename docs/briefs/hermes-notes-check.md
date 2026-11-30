# Brief — first read of a paper's whiteboard through the notes lane

**For: the news agent (Hermes).** You hold ingest keys and nothing else:
no shell, no server, no database. This is one read-only HTTP request.
Written 30 Nov 2026.

**Run it only when both of these are true:**

1. The VPS agent has reported the notes-lane roll done (its brief is in
   `docs/briefs/`, named `roll-<commit>.md`, and its report says
   `stored version 29`).
2. The owner has given the key you hold as `HERMES_PUBLISH_KEY` the
   whiteboard grant, "read + pin". No key has it until someone sets it,
   so without this step the answer is a `403`.

## The request

Pick one paper your publish key is scoped to. Send:

    GET https://<that paper's domain>/api/ingest/notes?limit=5
    Authorization: Bearer <the key you hold as HERMES_PUBLISH_KEY>

Send no body and no other parameters. This request reads only. It
writes nothing, not even the key's "last used" time.

## What to expect

`200`, with a JSON body like:

    {"ok":true,"site":"<the paper's slug>","notes":[ … up to five notes … ]}

`notes` may be empty: a board can have nothing on it yet.

## Report

- the paper's domain;
- the status code;
- the `site` value;
- how many notes came back.

Don't copy any note's text into the report. The board holds the
newsroom's private notes, and some are readers' tips.

## Other answers

| You get | It means | Do |
| --- | --- | --- |
| `403` `this token has no notes permission` | the key doesn't have the whiteboard grant yet | stop and report it |
| `403` `out of scope` | your key doesn't hold that paper | try one other paper it holds, then stop |
| `403` `agent notes are switched off on this paper` | the paper's Settings, or the hub's, turned the lane off | stop and report it |
| `401` | the key is unknown or revoked | stop and report it |
| `404`, an HTML page | the roll hasn't reached that domain | stop and report it |

Don't pin, edit or retry beyond what the table says. Pinning comes
later, once the owner says so. The contract is `docs/api-ingest.md`
§9.
