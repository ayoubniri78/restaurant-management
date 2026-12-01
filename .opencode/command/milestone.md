---
description: Implement one milestone from docs/PLAN.md on the current branch (usage /milestone M1)
agent: symfony-dev
---
First run `git branch --show-current`. If it prints master or main, STOP: do nothing and tell me to create the milestone branch first.
Otherwise read docs/PLAN.md and implement milestone $ARGUMENTS on the current branch.
Work step by step: code, tests, run them, then commit after each working step.
Tick the finished checkboxes in docs/PLAN.md and log design choices in docs/DECISIONS.md.
Note any mistake you made and corrected in docs/AI_NOTES.md.
Do not merge and do not push. Stop at the end of the milestone and summarize what works and what does not.