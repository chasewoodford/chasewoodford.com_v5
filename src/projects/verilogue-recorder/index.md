---
title: Verilogue Recorder App
layout: post.njk
featuredImage: screenshot-recorder.png
featuredImageAlt: app screenshots
date: 2022-06-03
tags: ["project"]
projectDescription: Redesign of Verilogue's Recorder mobile application.
---

The <a href="https://apps.apple.com/us/app/verilogue-recorder/id407804298" title="Verilogue Recorder on the App Store">Recorder app</a> is how physicians on Verilogue's research panel record
real-world conversations with their patients, and its goal has always been to make participating in research as easy as
possible. By 2020, the app's 2011-era codebase looked and felt its age, and parts of the process, like paper consent
forms and surveys that had to be finished on the web, were getting in the way.

Over two major releases, I redesigned every screen and rethought how physicians moved through the app, replacing a
linear, one-path flow with more options and more flexible navigation. I also built the frontend for two new features:
electronic consent and in-app chart data surveys, all in Objective-C and UIKit. I brought the same changes to our
<a href="https://play.google.com/store/apps/details?id=com.verilogue.recorder" title="Verilogue Recorder on Google Play">Android app</a>, too.

<div class="text-center"><img class="mw-100 mb-2" src="highlight-recorder-001.png" alt="Three versions of the Recorder home screen, from the original to the final dashboard"></div>
<p class="text-center small text-muted mb-4">The Recorder home screen through several of its first iterations.</p>

Key updates include:

<ol>
    <li><a href="#login" title="Jump to Redesigned Login Screen">Redesigned Login Screen</a></li>
    <li><a href="#navigation" title="Jump to Improved App Navigation">Improved App Navigation</a></li>
    <li><a href="#dashboard" title="Jump to New Quota Dashboard">New Quota Dashboard</a></li>
    <li><a href="#e-consent" title="Jump to Electronic Consent Collection">Electronic Consent Collection</a></li>
    <li><a href="#survey" title="Jump to Chart Data Survey Completion">Chart Data Survey Completion</a></li>
    <li><a href="#branding" title="Jump to Updated Branding and Collateral Material">Updated Branding and Collateral Material</a></li>
    <li><a href="#localization" title="Jump to Streamlined Localization">Streamlined Localization</a></li>
</ol>

<h4 id="login" class="mt-5 mb-3">Redesigned Login Screen</h4>

In the legacy app, the launch screen and the sign-in form were two separate views, which meant an extra tap before a
physician could even enter their credentials. I removed the old `LoginView` entirely and moved the sign-in inputs and 
logic onto the app's main view, alongside a refreshed logo and a vector line illustration that gave the screen some personality.

<div class="text-center"><img class="mw-100 mb-4" src="highlight-recorder-002.png" alt="Redesigned login screen highlight"></div>

A few smaller details made a big difference. I added a scroll view and keyboard handler so the inputs stayed
visible on smaller devices, fixed the return key behavior, and made sure the Sign In button re-enabled after a failed
attempt. I also included a "Forgot Your Password?" link, swapped the GIF logo for PNG image sets, replaced
the deprecated launch images with a launch screen storyboard, and tuned the layout for smaller screens and Display Zoom,
so the app's first impression looked sharp on every device.

<h4 id="navigation" class="mt-5 mb-3">Improved App Navigation</h4>

I started by cleaning up the nav bar: I moved the Verilogue logo into it, removed the slide animation on forward
movement, hid the default back button in favor of explicit Cancel actions, and added a `popToDashboard` method so that
any flow, whether it ended in a completed upload or a canceled recording, could return the physician to a predictable
home base.

As the app took on more responsibilities, a single stack of screens wasn't going to cut it anymore. I replaced the dashboard-as-root model with a tab bar containing three tabs, each with custom icons:

<ul>
    <li><strong>Dashboard</strong>: available research opportunities and earnings</li>
    <li><strong>Process & Upload</strong>: recorded interactions that still need processing or uploading</li>
    <li><strong>Account</strong>: the physician's account details, plus a new Contact Us form for messaging their Panel Manager</li>
</ul>

<div class="text-center mb-3"><img class="mw-100 my-4 shadow border" src="highlight-recorder-003.png" alt="Tab bar with Process &amp; Upload badge highlight"></div>

One small touch I liked was a badge on the Process & Upload tab showing how many recordings were waiting to be uploaded.
It's a tiny utility, but it gives physicians a persistent reminder without being obtrusive:

<pre class="rounded-4 mb-3"><code class="language-objectivec">+ (void) updateRecordingsPendingBadge:(UITabBarItem *)item
                                count:(int)countRecordingsPendingUpload
{
    (countRecordingsPendingUpload != 0) ?
        [item setBadgeValue:[NSString stringWithFormat:@"%d", countRecordingsPendingUpload]] :
        [item setBadgeValue:Nil];
}</code></pre>

The badge updates when the app first loads and every time the Dashboard appears. The tab structure also let me fix some
awkward behavior. Previously, deleting the last recording in the list kicked the user back to the Dashboard;
now the user stays on the Process & Upload tab and sees a friendly empty state explaining what to do next.

Along the way I moved the nav bar management code out of the base view controller and into the main view controller,
which simplified how each screen configured its own navigation. When iOS 15 changed the default look of nav bars,
I added a small appearance fix to keep ours looking and behaving the way they had before.

<h4 id="dashboard" class="mt-5 mb-3">New Quota Dashboard</h4>

My first pass at the Dashboard kept things simple: two tappable cards, built with a small `UIView+Card` utility, for
starting a new interaction or reviewing the ones waiting on the device. It eventually became the physician's view into
their monthly research quotas, with a personal greeting, their earnings, and a card for each available research
opportunity showing how many interactions they've submitted and how many have been processed against the quota.

<div class="text-center mb-3"><img class="mw-100 my-4 shadow border" src="highlight-recorder-004.png" alt="Quota dashboard highlight"></div>

Each card is its own XIB-backed view, `InteractionTypeCard`, built and positioned in a scroll view at runtime. To give
the Dashboard a bit of life, I wrote a small `AnimationsUtil` and used it to stagger the cards fading in, each one a
tenth of a second after the previous:

<pre class="rounded-4 mb-3"><code class="language-objectivec">for (InteractionType *interactionType in interactionTypes) {
    UIView *interactionTypeCard = [self buildInteractionTypeCard:interactionType yPos:yPos];
    interactionTypeCard.alpha = 0;
    [self.dashboardScrollView addSubview:interactionTypeCard];
    [AnimationsUtil fadeIn:interactionTypeCard withDuration:duration andWait:waitInt];
    waitInt += delay;
    yPos += spacer;
}</code></pre>

I also added empty and error states, so physicians with no open opportunities, or a failed network request, saw a clear
message instead of a blank screen. When navigating back to the Dashboard, the cards are cleared and the scroll position
resets to the top, so the list always reflects the latest quota numbers.

<h4 id="e-consent" class="mt-5 mb-3">Electronic Consent Collection</h4>

Every recorded interaction requires the patient's consent. Originally, the only way to collect it was to photograph a
signed paper form. That didn't work well for remote visits, which became far more common during Covid, and handwritten
forms had to be manually reviewed and entered into our systems, which left room for errors.

Electronic consent gave physicians a second option. Patients could give consent from
anywhere, and everything they entered arrived as digital data. I redesigned the consent flow around it. 
Before recording, the physician steps through two quick questions, each presented as a pair of large tappable cards.

The first asks, "How is the interaction taking place?" with options for In-Person or Virtually. The second asks, "How do
you plan to verify consent?" with options to Take Picture, for paper consent forms signed in person, or Enter Code, for
electronic consent through a web browser.

<div class="text-center"><img class="mw-100 my-4" src="highlight-recorder-005.png" alt="Consent questions highlight"></div>

When a physician chooses Enter Code, the app requests a one-time-use code from
the server and displays it alongside a web address, with simple instructions: tell the patient to open a browser, go
to the address, and enter the code. The patient then reviews and agrees to an e-signature disclosure, a HIPAA
authorization, and a participation confirmation on their own device.

<div class="text-center"><img class="mw-100 my-4" src="highlight-recorder-006.png" alt="Consent code and status highlight"></div>

While the patient works through the consent form, the app checks their status with the server and checks off each step,
so the physician can follow along. Once consent is confirmed, the app prompts the physician to begin recording.

I built the three consent views and their controllers, plus the progress indicators (with a fallback for older iOS
versions), the validation that required a consent photo before continuing on the picture path, and a fix to reduce the
size of consent photos before upload.

<h4 id="survey" class="mt-5 mb-3">Chart Data Survey Completion</h4>

Originally, physicians uploaded their recordings from the app, then logged in on the web to fill out a chart data
survey for each one. We added the option to complete the survey right in the app, as a new step after recording called
processing the interaction. Physicians who used it could finish all their research tasks from their phone, which also 
helped recordings become usable data sooner.

Recordings waiting to be processed live in the Process & Upload tab, where each row shows its processing status and a
hint for what to do next. Tapping a recording opens the Process Interaction view, where the physician can replay the 
recording to reorient themselves before tapping Next to begin answering questions.

<div class="text-center"><img class="mw-100 my-4" src="highlight-recorder-007.png" alt="Process &amp; Upload list highlight"></div>

The survey supports a variety of question types, each with its own view: text inputs, single and multi selects, a
searchable filter select for long option sets, and a container summary view for repeating items, where a physician can
add as many entries to a list as needed. Many questions also support "Unknown" and "Other, please specify" responses.

<div class="text-center"><img class="mw-100 my-4" src="highlight-recorder-009.png" alt="Survey question types highlight: single select, searchable multi select, and repeating list"></div>

I designed and styled each of these views, along with the survey navigation: Prev and Next buttons, an Exit button that 
lets physicians save their progress and come back, and a Clear Responses option, with a confirmation prompt, for 
starting over. I added context labels so questions inside a container showed which item they belonged to, Done buttons 
on keyboards, and consistent error messaging when a response wasn't valid. Then came a long tail of layout and 
constraint fixes so every view held up on the smallest supported device, the first-generation iPhone SE.

<h4 id="branding" class="mt-5 mb-3">Updated Branding and Collateral Material</h4>

Early in the project, I established the app's first real design system in code: a set of
brand color constants, the Noto Sans and Oswald typefaces, a `UIButton+StandardButton` category for consistently sized
and styled buttons, the card utility mentioned above, and a subtle glow animation on the recording controls.

<pre class="rounded-4 mb-3"><code class="language-objectivec">#define UI_COLOR_BRAND_PRIMARY [UIColor colorWithRed:29.0/255.0 green:54.0/255.0 blue:93.0/255.0 alpha:1.0] // #1D365D
#define UI_COLOR_BRAND_GREEN   [UIColor colorWithRed:61.0/255.0 green:139.0/255.0 blue:64.0/255.0 alpha:1.0] // #3D8B40
#define UI_COLOR_BRAND_WARN    [UIColor colorWithRed:242.0/255.0 green:90.0/255.0 blue:2.0/255.0 alpha:1.0]  // #F25A02</code></pre>

Later, I updated the logo assets and colors across every screen to match Verilogue's company-wide rebrand, and replaced
the original chevrons app icon with the new speech bubble.

<div class="text-center mb-3"><img class="mw-100 my-4" src="highlight-recorder-008.png" alt="Original and rebranded app icons highlight"></div>

I also created the collateral material that introduced physicians to the app: a step-by-step guide that walks them
through everything from signing in to uploading a finished recording, and a one-page checklist of what to do before,
during, and after a visit. For the App Store and Google Play, I put together the screenshots and wrote the listings.

<div class="text-center"><img class="mw-100 my-4" src="highlight-recorder-010.png" alt="Mobile app guide and recording checklist highlight"></div>

<h4 id="localization" class="mt-5 mb-3">Streamlined Localization</h4>

The app is localized in six languages: English, German, Spanish, French, Italian, and Portuguese. At first, each translated screen was its own localized copy
of the XIB file, which meant every layout change had to be made six times. I later replaced the localized XIBs with
localized strings wired through each view controller, so every language shared a single layout. That change removed
thousands of lines of duplicated interface code and made new screens far easier to translate and maintain.

<h4 class="mt-5 mb-3">Conclusion</h4>

Over the course of this project, the Recorder app went from a dated, decade-old interface to a modern, branded experience: a
streamlined login, tab-based navigation, a dashboard built around research quotas, a remote-friendly electronic consent
option, and in-app chart data surveys.

Together, the electronic consent option and in-app surveys gave physicians faster, more reliable alternatives to paper
forms and the trip to the web, which made participating easier and the resulting data more accurate.

This project was also my deepest dive into native mobile development. Working in Objective-C and UIKit, with Interface
Builder, Auto Layout, and a codebase older than some of the devices it ran on, taught me a lot about designing within
platform conventions and about how many small details, like keyboard handling, empty states, and constraint conflicts
on small screens, add up to an app that feels good to use. 

Bringing these same changes to our Android app gave me my first experience with native Android development, working in Java with XML layouts, 
fragments, and ConstraintLayout. Building each feature for both platforms was a great lesson in how the same design 
translates across two very different toolkits.
