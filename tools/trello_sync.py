#!/usr/bin/env python3
"""Create/update the JobMatchAI Trello board from docs/trello-board.json.

Get a key and token at https://trello.com/power-ups/admin (API key -> generate token), then:
    TRELLO_KEY=... TRELLO_TOKEN=... python3 tools/trello_sync.py            # dry run: shows what would change
    TRELLO_KEY=... TRELLO_TOKEN=... python3 tools/trello_sync.py --apply    # writes to Trello

Idempotent: lists and cards are matched by name, so running it twice does not duplicate anything.
Existing cards get their due date / completion updated; nothing is deleted.
"""
import json, os, sys, urllib.parse, urllib.request

API = "https://api.trello.com/1"
APPLY = "--apply" in sys.argv
KEY, TOKEN = os.environ.get("TRELLO_KEY"), os.environ.get("TRELLO_TOKEN")
if not KEY or not TOKEN:
    sys.exit("Set TRELLO_KEY and TRELLO_TOKEN environment variables.")


def call(method, path, **params):
    params.update(key=KEY, token=TOKEN)
    url = f"{API}{path}?{urllib.parse.urlencode(params)}"
    with urllib.request.urlopen(urllib.request.Request(url, method=method)) as r:
        return json.load(r)


def write(method, path, **params):
    print(("APPLY " if APPLY else "DRY   ") + method, path, {k: v for k, v in params.items() if k != "desc"})
    return call(method, path, **params) if APPLY else {"id": "dry-run"}


spec = json.load(open(os.path.join(os.path.dirname(__file__), "..", "docs", "trello-board.json")))
board = call("GET", f"/boards/{spec['board']}", fields="id,name")
print("Board:", board["name"])
lists = {l["name"]: l["id"] for l in call("GET", f"/boards/{board['id']}/lists", filter="open")}
cards = {c["name"]: c for c in call("GET", f"/boards/{board['id']}/cards", fields="name,due,dueComplete,idList")}

for lst in spec["lists"]:
    list_id = lists.get(lst["name"]) or write("POST", "/lists", name=lst["name"], idBoard=board["id"], pos="bottom")["id"]
    for card in lst["cards"]:
        fields = {"dueComplete": str(card.get("done", False)).lower()}
        if card.get("due"):
            fields["due"] = card["due"] + "T09:00:00.000Z"
        if card.get("desc"):
            fields["desc"] = card["desc"]
        existing = cards.get(card["name"])
        if existing:
            if existing["idList"] != list_id:
                fields["idList"] = list_id
            write("PUT", f"/cards/{existing['id']}", **fields)
            continue
        created = write("POST", "/cards", idList=list_id, name=card["name"], pos="bottom", **fields)
        if card.get("checklist"):
            cl = write("POST", "/checklists", idCard=created["id"], name="Checklist")
            for item in card["checklist"]:
                write("POST", f"/checklists/{cl['id']}/checkItems", name=item)
print("Done." if APPLY else "Dry run only. Re-run with --apply to write to Trello.")
