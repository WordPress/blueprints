'use strict';

// Suggested days before the first session or after the last one. Only the six-week
// application window comes from the program. IDs and group names travel with backups.
const curriculum = {
	source: 'https://learn.wordpress.org/course/wordpress-campus-connect-organizer-orientation/',
	minimumLeadDays: 42,
	guide: 'https://learn.wordpress.org/lesson/getting-started-planning-your-event/',
	lessons: [
		['Campus partnerships', 'https://learn.wordpress.org/lesson/welcome/'],
		['Planning your event', 'https://learn.wordpress.org/lesson/getting-started-planning-your-event/'],
		['Application and review', 'https://learn.wordpress.org/lesson/wpcc-application-process-overview/'],
		['Orientation options', 'https://learn.wordpress.org/lesson/orientation-call/'],
		['Event email and website', 'https://learn.wordpress.org/lesson/email-address-and-website-creation/'],
		['Budget and support', 'https://learn.wordpress.org/lesson/pre-planning-budgeting-and-event-support/'],
		['Venue and scheduling', 'https://learn.wordpress.org/lesson/venue-listing-and-event-scheduling/'],
		['Hosting and follow-up', 'https://learn.wordpress.org/lesson/hosting-the-event/'],
	],
	quiz: 'https://learn.wordpress.org/lesson/check-your-knowledge-2/',
	sponsor: 'Check current funding and campus contributions first. If you need local support, ask the program team to review the sponsor and proposed benefits. Allow two to three weeks for review.',
	// Each task is [id, day offset, title, guidance, prerequisite ID, lesson index].
	groups: {
		'Campus & approval': [
			['campus', -70, 'Meet your campus partner', 'Ask a faculty contact what students want to build. Agree on a free workshop or series and a way to keep students involved afterward.', null, 0],
			['organizers', -63, 'Invite faculty and student co-organizers', 'Pick dates around exams and name a lead organizer. For one campus, use the institution and city without repeating the city. For several campuses in one city, use the city.', 'campus', 1],
			['apply', -56, 'Submit the Campus Connect application', 'Apply at least six weeks ahead. Include the team, format, estimated attendance and learning goals. Watch for questions from a Community Program Supporter.', 'organizers', 2],
			['approved', -42, 'Complete orientation and confirm next steps', 'Work through the course independently or request a call. Review campus locations, costs and sponsor plans with your supporter. Confirm the application status before proceeding.', 'apply', 3],
			['site', -38, 'Check the event inbox and website access', 'Use an institutional email if available, or request an event inbox. Sign in to the site the team sets up, apply Campus Connect branding and check the global sponsor grid.', 'approved', 4],
		],
		'Teaching & calls': [
			['speakers', -36, 'Invite speakers and workshop facilitators', 'Ask the local WordPress meetup for teachers. Have each facilitator describe one thing students will build and what they need to bring.', 'approved', 7],
			['volunteers', -32, 'Recruit student volunteers and lab helpers', 'Cover check-in, accessibility requests and technical questions. Assign an experienced WordPress volunteer to support beginners during exercises.', 'approved', 7],
			['agenda', -26, 'Set the workshop schedule', 'Choose a Learn WordPress exercise that fits the class. Allow time for practice, questions and breaks. Share the timetable with teachers and students.', 'speakers', 7],
			['register', -21, 'Submit the listing and open free registration', 'Enter the name, date, place and summary on WordCamp Central. After budget approval and site review, wait for Scheduled status before launching. Use CampTix or another free sign-up option.', 'site', 6],
		],
		'Sponsors': [
			['budget', -41, 'Submit the budget for review', 'Use the Community Team template. Price essential supplies after accounting for campus resources. Ask your supporter to check the draft before formal review.', 'approved', 5],
			['benefits', -35, 'Check whether local support is needed', 'Compare approved funding with costs. If there is a gap, list a specific contribution such as printing or equipment and propose a simple acknowledgment.', 'budget', 5],
			['sponsors', -31, 'Request sponsor review if needed', 'Allow two to three weeks for the team to vet additional sponsors. Confirm benefits before promising recognition. Ask in #campusconnect on WordPress Slack for help.', 'benefits', 3],
			['recognition', -10, 'Verify sponsor credits and any invoices', 'Check approved logos and thank-you messages. For a cash sponsor, draft the sponsor post, then submit and track the invoice in the site’s Budget menu.', 'sponsors', 5],
		],
		'Lab & delivery': [
			['venue', -37, 'Confirm the room with campus staff', 'Reserve the date and room with the host department. Walk the accessible route and test seats, guest Wi-Fi, power, projection and sound.', 'campus', 6],
			['trial', -14, 'Try the exercise on a lab computer', 'Open WordPress Playground with student permissions. Test each step and prepare an offline demonstration in case Wi-Fi fails.', 'agenda', 7],
			['roles', -7, 'Brief facilitators and assign helpers', 'Walk through each session handoff. Agree who handles technical issues, where students can ask for help and who covers breaks.', 'volunteers', 7],
			['supplies', -2, 'Share materials and test the feedback form', 'Send the workshop links and handouts in advance. Open the student survey from the hosting lesson on a phone and check language options.', 'agenda', 7],
			['live', 0, 'Run the workshop and collect feedback', 'Have students build in pairs, pause for questions and offer help at a dedicated table. Reserve the last few minutes for the feedback form.', 'roles', 7],
		],
		'Student follow-up': [
			['thanks', 1, 'Thank the campus and invite students back', 'Send a follow-up exercise and the local meetup link. Ask whether students would like to form a Campus Connect Student Club.', 'live', 7],
			['certificates', 3, 'Prepare certificates if offering them', 'Confirm attendance and preferred names. Personalize the program template. Follow the hosting lesson if you want to request an additional signature.', 'live', 7],
			['report', 7, 'Complete the organizer survey and check expenses', 'Share highlights in #campusconnect. Track approved vendor payments or reimbursements in the event dashboard. Remove sensitive details from receipts before submitting them.', 'live', 5],
		],
	},
};
