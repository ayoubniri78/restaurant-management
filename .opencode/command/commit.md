---
description: Commit current changes on the current branch
agent: symfony-dev
---
Run `git branch --show-current`. If it prints master or main, STOP and tell me to create a branch.
Otherwise look at `git status` and `git diff`, group the changes into logical commits if needed.
Message format: `type: short summary`. Add the trailer `Co-authored-by: OpenCode <noreply@opencode.ai>`.
Do not amend, rebase, merge or push.