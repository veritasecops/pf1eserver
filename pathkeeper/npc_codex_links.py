"""Read-only Archives of Nethys references for published and edited Codex entries."""
import re
from urllib.parse import quote

from .feature_links import RACIAL_ABILITIES, aon_class_feature_headings, class_feature_reference
from .monster_links import AON, field_groups, normalize, parts, stat_label
from .npc_codex import WIZARD_SCHOOLS, class_label, entries
from .pf1_data import CLASSES, RACES
from .reference_links import reference_links

PRESTIGE = ("Arcane Archer", "Arcane Trickster", "Assassin", "Dragon Disciple", "Duelist",
            "Eldritch Knight", "Loremaster", "Mystic Theurge", "Pathfinder Chronicler", "Shadowdancer")


def codex_source(key):
    # Use the published identity even if an administrator renames the template.
    original = entries().get(key)
    if not original or original["category"] == "Iconic":
        return ""
    if original["category"] == "Animal companion":
        return "https://legacy.aonprd.com/npcCodex/appendix.html#appendix-1-animal-companions"
    name = original["name"].replace(" Of ", " of ").replace(" of The ", " of the ")
    return AON + "NPCDisplay.aspx?ItemName=" + quote(name, safe="")


DOMAINS = {name.lower(): AON + "DomainDisplay.aspx?ItemName=" + name for name in (
    "Air Animal Artifice Chaos Charm Community Darkness Death Destruction Earth Evil Fire Glory Good Healing "
    "Knowledge Law Liberation Luck Madness Magic Nobility Plant Protection Repose Rune Scalykind Strength Sun "
    "Travel Trickery Void War Water Weather").split()}
BLOODLINES = {name.lower(): AON + "BloodlineDisplay.aspx?ItemName=" + name for name in
              "Aberrant Abyssal Arcane Celestial Destined Draconic Elemental Fey Infernal Undead".split()}


def codex_value(heading, label, text, features):
    # Codex entries combine senses with initiative and domain choices with spells.
    if label in ("domain", "domains", "bloodline"):
        yield from parts(text, (), BLOODLINES if label == "bloodline" else DOMAINS)
        return
    groups = field_groups(heading, label, text)
    if label == "init":
        groups = ("skills", "abilities", "spells")
    elif label in {"base statistics", "raging statistics"}:
        groups = ("gear", "skills", "feats", "abilities", "spells")
    use_features = label in {"sq", "special attacks", "defensive abilities", "ac", "base statistics",
                             "raging statistics", "hp", "fort"} or "spell-like abilities" in label
    domain = re.search(r"\bDomains? (?!spell\b)", text) if "spells" in label else None
    yield from parts(text[:domain.end()] if domain else text, groups, features if use_features else {})
    if domain:
        yield from parts(text[domain.end():], (), DOMAINS)


def codex_fields(heading, fields, features):
    for label, value in fields:
        yield stat_label(label, {}), codex_value(heading.casefold(), label.casefold(), value, features)


def codex_references(key, entry):
    ancestry = normalize(entry["ancestry"])
    races = {race: AON + "RacesDisplay.aspx?ItemName=" + quote(data["name"]) for race, data in RACES.items()}
    features = {normalize(name): races[ancestry] for name in RACIAL_ABILITIES.get(ancestry, ())}
    classes = {normalize(name): AON + "PrestigeClassesDisplay.aspx?ItemName=" + quote(name) for name in PRESTIGE}
    deities = reference_links()["deities"]
    for name, _ in entry["classes"]:
        base, _, deity = normalize(name).partition(" of ")
        class_id = "wizard" if base in WIZARD_SCHOOLS else base.replace(" ", "-")
        if deity and (url := deities.get(deity.replace(" ", "-"))):
            classes[deity] = url
        if class_id not in CLASSES:
            continue
        profile = CLASSES[class_id]
        classes[base] = profile["url"]
        for ability in aon_class_feature_headings().get(class_id, {}):
            if url := class_feature_reference(class_id, profile, ability):
                features[ability] = url
    return {
        "source": codex_source(key),
        "ancestry": parts(entry["ancestry"], ("types",), races),
        "classes": parts(class_label(entry), (), classes),
        "sections": {heading: codex_fields(heading, fields, features)
                     for heading, fields in entry["sections"].items() if fields},
    }
