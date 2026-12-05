---
name: update-agent-config
description: >-
  Add, edit, or reorganize AI assistant rules, skills, subagents, or settings so everything stays compatible with both
  Google Antigravity and Claude Code. Use whenever modifying AGENTS.md, CLAUDE.md, or anything under .agents/ or
  .claude/. Not for plugin application code or WordPress runtime configuration.
---

# Update agent config (Antigravity + Claude Code)

This repo shares one canonical source of truth in `AGENTS.md` and `.agents/` across **Google Antigravity** (App, CLI
`agy`, IDE) and **Claude Code**. Follow these rules whenever you add, rename, or edit assistant config so neither tool
silently drops a rule, skill, or subagent.

## Layout invariants

| Path | Role |
|---|---|
| `AGENTS.md` | Canonical always-on instructions (Antigravity reads natively) |
| `CLAUDE.md` | `@AGENTS.md` (Claude Code import; keep as a single-line pointer) |
| `.agents/rules/*.md` | Canonical modular rules (shared via symlink) |
| `.agents/skills/<name>/SKILL.md` | Canonical skills (shared via symlink) |
| `.agents/agents/<name>.md` | Antigravity-native custom subagents |
| `.claude/rules` | Relative symlink `../.agents/rules` — never replace with a real directory |
| `.claude/skills` | Relative symlink `../.agents/skills` — never replace with a real directory |
| `.claude/agents/<name>.md` | Claude Code-native custom subagents (paired with `.agents/agents/`, **not** symlinked) |

Antigravity does not use a workspace `.gemini/` folder or `GEMINI.md` here. Always reference `.agents/rules/...` and
`.agents/skills/...` in docs, skills, agents, and comments — not `.claude/...`.

## Rules (`.agents/rules/*.md`)

1. **Keep rules flat** directly inside `.agents/rules/`. Antigravity scans only one level deep (nested folders are
   ignored unless listed in `.agents/rules.json`).
2. **Use dual YAML frontmatter** on every file so both assistants load it:
   ```yaml
   ---
   trigger: glob
   description: "One-line summary of what this rule covers."
   globs: "**/path/one/**, **/path/two/file.ts"
   paths:
     - "path/one/**"
     - "path/two/file.ts"
   ---
   ```
   - **Antigravity** requires `trigger` (`glob`, `model_decision`, `always_on`, or `manual`) — files without a valid
     `trigger` are silently discarded.
   - **`globs`** is a comma-separated string. Prefix every pattern with `**/` and **expand `{a,b}` brace groups** into
     separate comma-separated entries (commas inside braces break comma splitting). Always double-quote `globs`.
   - **`paths`** is Claude Code's YAML list of repo-relative patterns. Keep `paths` and `globs` covering the exact same
     files whenever you change either one.
   - Valid YAML matters: a syntax error causes Claude Code to load the rule unconditionally and Antigravity to drop it.

## Skills (`.agents/skills/<name>/SKILL.md`)

1. **Keep skills one level deep** at `.agents/skills/<kebab-name>/SKILL.md`.
2. **Frontmatter uses only `name` and `description`.** Put both what the skill does and when to use (or not use) it
   inside `description` (use YAML `>-` for multi-line text). Don't rely on Claude-only `when_to_use` — Antigravity only
   reads `name` and `description` during skill discovery.
3. **Keep tool instructions agent-agnostic.** When a step mentions an assistant-specific tool or command, name the
   equivalent for both (e.g., `claude-in-chrome` in Claude Code vs. `/browser` in Antigravity; `AskUserQuestion` vs.
   `ask_question`).
4. **Update `AGENTS.md`**'s Skills list whenever you add, rename, or remove a skill.

## Subagents (`.agents/agents/` and `.claude/agents/`)

Do **not** symlink `.claude/agents` to `.agents/agents`: their frontmatter schemas and tool names differ.

- **Keep both files in sync** when editing a shared subagent's prompt or checklist.
- **`.claude/agents/<name>.md`**: uses Claude Code frontmatter (`name`, `description`, `tools`, `disallowedTools`).
- **`.agents/agents/<name>.md`**: uses Antigravity frontmatter (`name`, `description`, `subagent`, `mainAgent`, `model`,
  `commandExecutionPolicy`). **Omit `tools:`** unless targeting only one Antigravity surface — tool names differ between
  Antigravity CLI (`read_file`) and IDE (`view_file`), and unmapped tool names can cause a subagent to hang. Enforce
  read-only behavior with `commandExecutionPolicy: sandbox` and explicit prompt instructions.

## Packaging hygiene

Keep AI assistant files out of the distributable plugin ZIP. `scripts/exclude-from.txt` lists paths excluded from
`scripts/build.sh` (`.agents/`, `.claude/`, `AGENTS.md`, `CLAUDE.md`). Add any new top-level AI config file or folder
there too.

## Verify

Run this check after any edit to `.agents/` or `.claude/`:

```bash
ruby -ryaml -e '
  errors = []
  %w[.claude/rules .claude/skills].each do |link|
    expected = "../.agents/#{File.basename(link)}"
    errors << "#{link} must symlink to #{expected}" unless File.symlink?(link) && File.readlink(link) == expected
    errors << "#{link} target missing" unless File.directory?(link)
  end

  Dir.glob(".agents/rules/*.md").sort.each do |f|
    m = File.read(f).match(/\A---\n(.*?)\n---\n/m)
    next errors << "#{f}: missing frontmatter" unless m
    d = YAML.safe_load(m[1])
    errors << "#{f}: invalid trigger" unless %w[glob model_decision always_on manual].include?(d["trigger"])
    errors << "#{f}: missing description" unless d["description"].is_a?(String) && !d["description"].empty?
    if d["trigger"] == "glob"
      errors << "#{f}: missing globs string" unless d["globs"].is_a?(String) && !d["globs"].empty?
      errors << "#{f}: unexpanded brace in globs" if d["globs"].to_s.include?("{")
      errors << "#{f}: missing paths array" unless d["paths"].is_a?(Array) && !d["paths"].empty?
    end
  end

  Dir.glob(".agents/skills/*/SKILL.md").sort.each do |f|
    m = File.read(f).match(/\A---\n(.*?)\n---\n/m)
    next errors << "#{f}: missing frontmatter" unless m
    d = YAML.safe_load(m[1])
    errors << "#{f}: missing name" unless d["name"].is_a?(String) && !d["name"].empty?
    errors << "#{f}: missing description" unless d["description"].is_a?(String) && !d["description"].empty?
    errors << "#{f}: fold when_to_use into description" if d.key?("when_to_use")
  end

  %w[.agents/agents .claude/agents].each do |dir|
    Dir.glob("#{dir}/*.md").sort.each do |f|
      m = File.read(f).match(/\A---\n(.*?)\n---\n/m)
      next errors << "#{f}: missing frontmatter" unless m
      d = YAML.safe_load(m[1])
      errors << "#{f}: missing name" unless d["name"].is_a?(String) && !d["name"].empty?
      errors << "#{f}: missing description" unless d["description"].is_a?(String) && !d["description"].empty?
      errors << "#{f}: omit tools in Antigravity agent" if dir == ".agents/agents" && d.key?("tools")
    end
  end

  abort errors.join("\n") unless errors.empty?
  puts "Agent config OK"
'
```

Then confirm both assistants pick up the change: `/skills reload` (or **Customizations**) in Antigravity, and `/skills`
or `claude --debug` in Claude Code.
