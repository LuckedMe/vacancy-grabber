# Dashboard: last 30 days chart

## Intent

The Dashboard shows recent activity at a glance, and the full history below it.

## Design

Order of the cards:

1. Vacancy Status
2. **Last 30 Days Resume Sent** (new): today and the 29 days before
3. Monthly Resume Sent
4. **All-Time Daily Resume Sent**: the former "Daily Resume Sent", from the first day

"The first day" is the day the user's first vacancy was added (where the API's daily series starts), not the day of the first sent resume.

- One chart component serves both daily charts; a setting says how many days to show. The API already returns one entry per day up to today, so the backend does not change.
- The 30-day chart always spans 30 days, also with a shorter history. A day with nothing sent counts as 0. Value labels stay on for phones.
- With nothing sent in those 30 days it says "No resumes sent in the last 30 days."
- The all-time chart behaves as before (value labels off on phones, "No resumes sent yet."). The title inside it changes to match the card.

## Approaches

- **One shared component (chosen):** a small prop, no duplicated options.
- **A second component:** would repeat most of the existing one.
- **A backend endpoint for 30 days:** not needed, the browser already has the days.

## Not in scope

The other two charts, the API, and zoom behaviour.
