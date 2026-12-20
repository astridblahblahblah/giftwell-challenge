# Prompts

I worked in one Claude Code session (desktop app, Claude Opus 5.5) for the whole challenge. Below are my prompts in order, verbatim. Claude read the code, ran commands and tests, drove a browser for end-to-end checks, and proposed changes; I reviewed them and made the product and scope calls described in `SUBMISSION.md` (section 7).

A full export of the session (every tool call and response) is available on request. I haven't committed it because it also contains unrelated local context from my machine.

---

1. > ok claude, we are about to do a coding challenge. create a new repo on local and clone this https://github.com/chuffed-public/challenge/blob/main/CHALLENGE.md repo. we will then go from there.

2. > ok claude, lets pick this up again. first i need you to do a quick evaluation of the state of the codebase. do we have tests? if yes, is there a test for the reported bugs? if no, can we add at least this test to reproduce the bugs in ticket 1 and 2? also check if there are other areas in the code that might have the same pattern as these bugs. when you are done with that collate the results. while this is a general check of the codebase state, you can keep in mind the 2 tickets we are trying to fix when you look at the code in general too. once this is done, we can proceed with the tickets. thanks

3. > lets quickly discuss the approach. for ticket 1, can you foresee any side effects for this? it seems straightforward enough but will this affect any of the pending payments that we have now? are there any pending payments at all?

4. > ok this is good. add to the to-do list for Ticket 1 brief comms for product and support letting them know what the problem was and how this fix is only for new charges. they can decide what they want to do then.
   > for item 5, is this a matter of clicking a start again button? if they have to add the same card twice this is not ideal because it is a source of friction. i know i would find this annoying

5. > yes, ok if its just the greeting card that they would have to enter again then it is a minor issue so move that to improvements. i agree that it doesnt have to be here. in my mind, i thought you meant the payment card details. anyway, proceed with ticket one.

6. > ok go on

7. > yes for ticket 2 notes under reconciliation being under product, we could potentially look into a manual retry as an improvement as well. for each donation that can be verified paid but card not sent, support can manually retrigger the email. can you quickly look into this and if there are other problems with this approach flag it too.
   > as for the browser tests, can you quickly do them, we have time to do it anyway

8. > very well, yes the manual trigger is an improvement. i agree it is likely that it will be a command engineers run but eventually it might be better if support can do it themselves to free up engineer time. but yes, add this to nice to have or future improvement list.
   > now 2 things from the worth knowing section that we havent discussed, let PR2 target PR1, in this case, it is cleaner this way and easier for reviewers.
   > for this: The success screen says "A receipt has been sent to …", but nothing sends one. I've noted it as a follow-up rather than fixing it here. >> can you explain what the follow-up contains? if its part of the full solution to the ticket, maybe we need to make that call to just fix it here?

9. > yes go and fix the wording in this PR, we can flag the actual receipt email as a follow-up.

10. > ok go ahead.

11. > ok first lets push the PRs. we have about an hour on the clock, so we can do ticket 3 for at most 30 minutes and then we can review #4 in the last 30 minutes.

12. > ok first things first, can you send me the reviewer names id have to share the repo with. and then lets sort out the ci situation on github. the local ci might be ok, so if we cannot sort this out in 10 minutes, lets leave it at that. do you have screenshots of the e2e browser tests for ticket 3? i want you to add that as a comment to the PR too along with the test table so its handy for the reviewers

13. > ok lets make the repo public, i will send the link to them through linkedin. dont worry about the commit author, this is fine. ok can you confirm that CI was run on local and all passed?

14. > close and reopen the last one to see if it triggers it, i am on the base plan and i should have enough action minutes to run CI. but i will open up another session for this github problem.

15. > ok since we have 31 minutes left, run CI on local docker so it will at least close enough to how github would run it

16. > then while that is running lets go through the submission notes
