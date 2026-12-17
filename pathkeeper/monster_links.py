"""Link stat-block text without putting HTML in editable monster snapshots."""
from functools import lru_cache
import json
from pathlib import Path
import re
from urllib.parse import quote, unquote

from .monsters import monsters
from .reference_links import reference_links

DATA = Path(__file__).parent / "data"
AON = "https://www.aonprd.com/"
WORD = re.compile(r"\w+(?:[-'’]\w+)*|\+\d+")
LABELS = {"dr": "damage reduction", "sr": "spell resistance", "immune": "immunity",
          "resist": "resistance", "weaknesses": "vulnerabilities"}


def normalize(text):
    return text.casefold().replace("’", "'").replace("–", "-")


def load(name):
    return json.loads((DATA / f"{name}.json").read_text(encoding="utf-8"))


@lru_cache
def targets():
    # Names come from bundled AoN indexes. Never interpret sheet text as a URL.
    refs = reference_links()
    skills = {key.replace("-", " "): url for key, url in refs["skills"].items()}
    skills["knowledge"] = skills["knowledge arcana"]
    feats = {normalize(name): item["url"] for name, item in load("feats").items() if item.get("url")}
    spells = {}
    roman = "i ii iii iv v vi vii viii ix".split()
    for item in load("spells"):
        name = normalize(item["name"])
        spells[name] = item["url"]
        if re.search(r" [1-9]$", name):
            spells[name[:-1] + roman[int(name[-1]) - 1]] = item["url"]
        if ", " in name:
            base, modifier = name.rsplit(", ", 1)
            spells[f"{modifier} {base}"] = item["url"]

    gear = {}
    for group in ("equipment_index", "weapons", "armor"):
        for item in load(group).values():
            if item.get("url"):
                for name in (item["name"], *item.get("aliases", [])):
                    gear[normalize(name)] = item["url"]
    for alias, name in {"short bow": "shortbow", "long bow": "longbow", "leather armor": "leather",
                        "arrows": "arrows (20)", "bolts": "crossbow bolts (10)"}.items():
        gear[alias] = gear[name]
    for material in ("silver", "wooden", "gold", "iron"):
        for symbol in ("holy symbol", "unholy symbol"):
            gear[f"{material} {symbol}"] = gear[f"holy symbol ({material})"]
    gear["backpack"] = gear["backpack (common)"]
    gear["bullets"] = gear["sling bullets (10)"]
    gear["tanglefoot bags"] = gear["tanglefoot bag"]
    for item in load("magic_items"):
        name = normalize(item["name"])
        # The magic item index also lists ioun stones by color alone.
        if "Ioun%20Stone" in item["url"] and " " not in name:
            continue
        gear[name] = item["url"]
        if name.startswith("ring of wizardry (type "):
            gear[name.replace("(type ", "").rstrip(")")] = item["url"]
        gear[re.sub(r" \((\+\d+)\)$", r" \1", name)] = item["url"]

    rules = load("monster_rules")

    def index(page):
        return {normalize(name): f"{AON}{page}.aspx?ItemName={quote(name)}" for name in rules[page]}

    abilities = index("UMR")
    types = {**index("MonsterSubtypes"), **index("MonsterTypes")}
    creatures = {}
    for monster in monsters().values():
        url = monster["url"]
        creatures[normalize(unquote(url.split("ItemName=")[1]))] = url
        for row in monster["rows"]:
            creatures[normalize(row["name"])] = url
    attacks = {}
    for name in ("bite", "claw", "gore", "hoof", "slam", "sting", "tail slap", "tentacle", "wing"):
        attacks[name] = attacks[name + "s"] = abilities["natural attacks"]
    attacks["hooves"] = abilities["natural attacks"]
    return {"attacks": attacks, "classes": refs["classes"], "skills": skills, "feats": feats, "spells": spells, "gear": gear,
            "abilities": abilities, "types": types, "creatures": creatures}


def field_groups(heading, label, value):
    if heading.startswith('creatures in "'):
        return ()
    if label in {"skills", "racial modifiers", "skill"}:
        return ("skills",)
    if "feat" in label:
        return ("feats", "gear", "skills", "abilities")
    if label in {"melee", "ranged"}:
        return ("gear", "abilities", "attacks")
    if label == "ac":
        return ("gear",)
    if label in {"treasure", "gear", "combat gear", "other gear"}:
        return ("gear", "spells")
    if "spell" in label or (not label and heading == "offense"):
        return ("spells", "creatures")
    if not label and re.search(r"\b(?:fine|diminutive|tiny|small|medium|large|huge|gargantuan|colossal)\b", value, re.I):
        return ("types",)
    if not label and " cr " in heading:
        return ("classes", "types")
    if label == "senses":
        return ("abilities", "skills", "spells")
    if label in {"sq", "special attacks", "defensive abilities", "immune", "weaknesses",
                 "aura", "hp", "speed", "cmd", "resist", "languages"}:
        return ("abilities",)
    return ()


def parts(text, groups, links):
    """Yield untouched text slices, preferring the longest whole name at each position."""
    if not (groups or links):
        yield text, None
        return
    tables = [links, *(targets()[group] for group in groups)]
    words = list(WORD.finditer(text))
    cursor = 0
    for i, word in enumerate(words):
        start = word.start()
        if start < cursor:
            continue
        for end_word in reversed(words[i:i+12]):
            end = end_word.end()
            if text[end:end+1] == ")" and "(" in text[start:end]:
                end += 1
            key = normalize(text[start:end])
            url = next((table[key] for table in tables if key in table), None)
            # AoN appends superscript markers to domain spells and bonus feats.
            if not url and text[end-1] in "DBM" and end-start > 1 and text[end-2].islower():
                key = key[:-1]
                url = next((table[key] for table in tables if key in table), None)
                end -= 1
            if isinstance(url, str) and url.startswith((AON, "https://aonprd.com/", "https://legacy.aonprd.com/")):
                if start > cursor:
                    yield text[cursor:start], None
                yield text[start:end], url
                cursor = end
                break
    if cursor < len(text):
        yield text[cursor:], None


def stat_label(label, links):
    if label.casefold() in LABELS:
        return [(label, targets()["abilities"][LABELS[label.casefold()]])]
    return parts(label, ("abilities",), links)


def monster_fields(section):
    heading = section["heading"].casefold()
    links = {normalize(name): url for name, url in section.get("links", {}).items()}
    for label, value in section["fields"]:
        if heading.startswith('creatures in "'):
            label_parts = parts(label, ("creatures",), links)
        else:
            label_parts = stat_label(label, links)
        value_parts = parts(value, field_groups(heading, label.casefold(), value), links)
        yield label_parts if label else (), value_parts if value else ()
