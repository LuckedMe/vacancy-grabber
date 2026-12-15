# Frontend view check

Result of `/fix-frontend-view`, 2026-12-15: `/dashboard`. Local site, demo user, at 390x844, 820x1180 and 1440x900. The demo user has sent no resume, so the charts with data were judged with made-up API answers in the browser (nothing written to the database): no sent resume, two days of history and 400 days, at 390 and 1440px, time zone `Europe/Kyiv`.

No page overflow at any size.

## Fixed

| Where | Size | Problem | Fix |
|---|---|---|---|
| resume charts, nothing sent | all | empty grid, a lone "0" | "No resumes sent yet." |
| resume charts | all | axis did not start at 0, ticks such as 2.5 | from 0, whole numbers |
| "by day", short history | all | hours of a single day on the axis | at least two weeks wide |
| "by day", long history | phone | a label per day covered the chart | labels off below 600px, values on tap |
| "Vacancy Status" | all | "In-Progress" without its count when 0 | "In-Progress: 0" |
| all charts | all | blank space above and below | outer margin removed |

## Not fixed

- "by day" over a long history is a row of spikes, and on a phone it has no zoom buttons. Showing only the last weeks would change what the chart does: decide first.
- A browser west of the server's time zone shows each day of the resume charts one day early.
- Every card title is repeated by its chart title ("Monthly Resume Sent" / "Resume Sent by Month").

Not checked: tooltips, zoom and the chart menu; the tablet width with made-up data.
