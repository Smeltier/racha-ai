# Business Rules

This document describes the current business rules for groups, invitations,
categories, and expenses.

## Group roles and permissions

The user who creates a group becomes its first administrator. New members who
join through an accepted invitation are regular members.

| Action | Administrator | Member |
| --- | --- | --- |
| View group information, categories, and expenses | Yes | Yes |
| Create expenses | Yes | Yes |
| Edit or delete expenses | Yes | No |
| Create, rename, recolor, or delete categories | Yes | No |
| Invite users and view group invitations | Yes | No |
| Cancel a pending invitation | Yes | No |
| Promote or demote members | Yes | No |
| Remove another member | Yes | No |
| Leave the group | Yes, subject to the last-administrator rule | Yes |

Only group members can create or view expenses and categories. The payer and
every expense participant must belong to the group. A category assigned to an
expense must also belong to that group.

## Administrator safeguards

A group must retain at least one administrator while it has other members:

- The last administrator cannot be removed.
- The last administrator cannot be demoted.
- The last administrator cannot leave while other members remain.
- If the last administrator is also the only member, they can leave; the group
  is then marked as deleted.

An administrator can remove themselves only if another administrator remains.

## Invitations

- Only administrators can create, view, or cancel invitations for a group.
- Invitations can only be sent to registered users. An administrator cannot
  invite themselves or someone who is already a group member.
- An invitation expires seven days after it is created.
- Only the invited user can accept or decline their invitation. Accepting adds
  them to the group as a regular member.
- Only pending invitations can be accepted, declined, or cancelled.
- Cancelling a pending invitation deletes it; it does not change it to a
  separate “cancelled” status.
- A second pending invitation for the same user and group cannot be created.
- When a new invitation is created, any existing non-pending invitation for
  that user and group is deleted and replaced. This includes accepted,
  declined, and expired invitations. An invitation past its expiry is treated
  as expired before this check.

Invitation statuses are `pending`, `accepted`, `declined`, and `expired`.
Expired invitations are marked as such when invitation data is processed; the
application does not rely on a separate scheduled job.

## Expense splits

An expense must have at least one participant. Each participant's share must
be greater than zero, and all participants must be members of the expense's
group.

### Equal splits

The total is divided as evenly as possible in whole cents. Any remaining cents
are assigned one at a time to participants in the order provided.

For example, splitting 5 cents between three participants results in shares
of 2, 2, and 1 cent.

An equal split cannot create a zero-cent share. For example, 1 cent cannot be
split between two participants.

### Custom splits

For a custom split, the shares are provided individually. The sum of all
shares must equal the expense total exactly, in cents. Empty splits, zero-value
shares, and totals that do not match the expense amount are rejected.
