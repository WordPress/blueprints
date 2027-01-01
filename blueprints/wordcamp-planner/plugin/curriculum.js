'use strict';

// Suggestions relative to the first day for preparation and the last day for follow-up.
// Task IDs, group names and order travel with saved plans.
const curriculum = {
	source: 'https://learn.wordpress.org/course/wordcamp-organizer-training/',
	guide: 'https://make.wordpress.org/community/handbook/wordcamp-organizer/',
	// The course tests knowledge of these handbook topics. Each task links to its reading.
	lessons: [
		['Application and approval', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/become-an-organizer/application-process/'],
		['Local organizing team', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/first-steps/the-organizing-team/'],
		['Venue contract', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/first-steps/venue-contract/'],
		['Budget and finances', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/first-steps/budget-and-finances/'],
		['Venue and date', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/first-steps/venue-and-date/'],
		['Publicity', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/planning-details/publicity/'],
		['Speaker outreach', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/planning-details/speakers/'],
		['Volunteers', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/planning-details/volunteers/'],
		['CampTix registration', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/first-steps/web-presence/using-camptix-event-ticketing-plugin/'],
		['Speaker selection', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/planning-details/speakers/wordcamp-speaker-selection/'],
		['Contributor Day', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/contributor-day/'],
		['Fundraising', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/planning-details/fundraising/'],
		['Local sponsorship', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/planning-details/fundraising/local-wordcamp-sponsorship/'],
		['Sponsor invoices', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/first-steps/budget-and-finances/creating-sponsor-invoices/'],
		['Global sponsor benefits', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/planning-details/fundraising/global-community-sponsorship-for-event-organizers/'],
		['Venue accessibility', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/first-steps/venue-accessibility-checklist/'],
		['Backup plans', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/planning-details/backup-plans/'],
		['Vendor payments', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/first-steps/budget-and-finances/submitting-payment-requests/'],
		['Video planning', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/video/video-planning/'],
		['During WordCamp', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/during-wordcamp/'],
		['After the event', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/after-its-over/'],
		['Reimbursement requests', 'https://make.wordpress.org/community/handbook/wordcamp-organizer/first-steps/budget-and-finances/reimbursement-requests/'],
	],
	sponsor: 'Check the funding gap and global sponsor commitments with your Event Supporter. Confirm budget approval and sponsor eligibility before accepting funds.',
	// Each task is [id, day offset, title, guidance, prerequisite ID, reading index].
	groups: {
		'Getting started': [
			['apply', -175, 'Apply to organize a WordCamp', 'Ask your local meetup what people want to learn. First-time teams should apply about six months before their target date. Wait for organizer approval before planning.', null, 0],
			['approved', -160, 'Confirm approval and complete orientation', 'Check the Community team’s response. New lead organizers must take the Learn WordPress course. Meet your Event Supporter and confirm access to the event inbox and site.', 'apply', 0],
			['organizers', -155, 'Open the call for local co-organizers', 'Welcome first-time organizers. Assign leads for finance, speakers, sponsors, accessibility, video and volunteer support. Agree who covers each role if someone is away.', 'approved', 1],
			['venue', -145, 'Compare venues and submit the contract', 'Check capacity, access, equipment, cancellation terms and insurance needs. Send the venue-signed agreement to WordPress Community Support (WPCS) for signature. Never sign or pay a deposit yourself.', 'approved', 2],
			['budget', -140, 'Review quotes and submit the budget', 'Get current quotes for the venue, food, recording and any Contributor Day or social event. Include taxes and contingency. Review with your Event Supporter before submitting in the dashboard.', 'approved', 3],
			['ready', -125, 'Verify budget and venue approvals', 'Check the approval messages and signed venue agreement. Confirm the date with the venue. Wait for budget approval before selling tickets or accepting sponsor funds.', 'budget', 4],
			['site', -121, 'Launch the site and announce the date', 'Complete the WordCamp tracker. Publish the date, venue, Code of Conduct, reporting contacts and access details. Share the announcement with local meetups and community newsletters.', 'ready', 5],
		],
		'Calls & program': [
			['speakers', -120, 'Open the call for speakers', 'List formats, deadlines and review criteria. Invite local speakers from underrepresented groups and offer first-time presenters a chance to practice.', 'site', 6],
			['volunteers', -113, 'Open the call for volunteers', 'Post duties, shift lengths and an accessible sign-up form. Ask when people are available and which sessions they hope to attend. Schedule an orientation.', 'site', 7],
			['tickets', -95, 'Test CampTix and open registration', 'Set ticket quantities and prices from the approved budget. Test checkout, confirmation emails and refunds. Provide a way to request accommodations and flag dietary needs.', 'site', 8],
			['select', -85, 'Review proposals and reply to every speaker', 'Assess talks against the published criteria. Check the mix of topics, experience levels and voices. Confirm alternates, bios and recording permissions.', 'speakers', 9],
			['schedule', -50, 'Publish the schedule and any Contributor Day plans', 'Check room sizes, breaks and speaker conflicts. If hosting Contributor Day, confirm table leads and publish setup instructions and a first task for newcomers.', 'select', 10],
		],
		'Sponsors': [
			['benefits', -135, 'Draft sponsorship packages', 'Estimate the gap after ticket revenue and global support. List the recognition your team can deliver. Review packages with your Event Supporter before offering them.', 'budget', 11],
			['sponsors', -116, 'Open the sponsor call and contact local partners', 'Use the worksheet to match each request to a specific need. Check eligibility with the program team. Never offer speaking slots or attendee details as benefits.', 'site', 12],
			['invoices', -85, 'Track sponsor agreements and invoices', 'Confirm the agreement and create a draft sponsor post. Where an invoice is needed, submit it under Budget → Sponsor Invoices and track payment before publishing the post.', 'sponsors', 13],
			['credits', -21, 'Confirm sponsor recognition and booth space', 'Check current global benefits by tier and local commitments. Verify logos, links, booth arrangements and stage acknowledgments with each sponsor.', 'sponsors', 14],
		],
		'Event delivery': [
			['access', -42, 'Publish the arrival and access guide', 'Walk the route from the entrance to check-in, rooms, restrooms and food service. Describe step-free access, quiet spaces, known barriers and how to ask for help.', 'venue', 15],
			['rota', -28, 'Assign volunteer shifts and backup plans', 'Cover check-in, rooms, breaks and technical support. Agree who responds if a speaker cancels, doors are locked or Wi-Fi fails. Share the backup plan with shift leads.', 'volunteers', 16],
			['vendors', -14, 'Confirm supplies, deliveries and vendor payments', 'Recheck meal counts, dietary labels, badges, signs and any swag. Track approved vendor invoices under Budget → Vendor Payments. Verify delivery times and payment status.', 'ready', 17],
			['av', -7, 'Rehearse the room and recording setup', 'Assign a volunteer to each camera. Record and replay a test clip. Check microphones, captions, slides, recording permissions, spare cables and offline copies.', 'rota', 18],
			['live', 0, 'Brief the team and run check-in', 'Show volunteers the organizer desk and Code of Conduct reporting process. Test check-in and its backup. Check on room transitions, breaks and access requests throughout the day.', 'rota', 19],
		],
		'After the event': [
			['feedback', 1, 'Send thanks and invite feedback', 'Thank speakers, volunteers, sponsors, vendors and venue staff. Send attendees the survey, lost-and-found information and a local meetup invitation.', 'live', 20],
			['wrap', 7, 'Reconcile expenses and hand off recordings', 'Match payments to the budget. Group approved out-of-pocket receipts by purchaser and redact sensitive details before requesting reimbursement. Check releases and send labeled recordings to WordPress.tv.', 'live', 21],
			['debrief', 14, 'Review feedback and plan the handoff', 'Discuss attendance, accessibility, spending and participant feedback. Assign owners to unfinished work and document what the next local team should keep or change.', 'feedback', 20],
		],
	},
};
