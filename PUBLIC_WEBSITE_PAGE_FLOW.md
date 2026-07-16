# Public Website Page Flow Brief

This document is a design brief for the client-facing public website only. It does not cover the admin panel or authenticated client portal.

The goal is to help a designer create unique, attractive page designs before implementation. The website should keep the existing blue/white compliance theme, but move away from crowded card-heavy layouts. The preferred direction is clearer, more spacious, more guided, and more visually memorable.

## Global Design Direction

### Desired Feeling

The site should feel like a calm compliance pathway, not a pile of content blocks. Visitors should quickly understand:

- What the firm does
- Which framework they need help with
- Which service matches their current stage
- What they will receive at the end of an engagement
- How to make an enquiry

### Visual Language

Keep:

- Blue and white ISO/compliance theme
- Clean, professional, trustworthy tone
- Audit-ready / systems / evidence / pathway feeling

Improve:

- More negative space
- Stronger visual hierarchy
- Less repetition of standard cards
- More guided layouts and unique section shapes
- Better storytelling between sections

Suggested design motifs:

- Vertical compliance pathway moving from top to bottom
- Blueprint lines, evidence trails, checkpoints, stamps, or audit markers
- Alternating left/right content around a central route
- “System layers” showing documents, evidence, actions, and audit readiness
- Progress map or maturity model for services
- Framework selector or comparison-style layout

## Global Page Shell

### Header

Purpose: orient the visitor and make it easy to find frameworks, services, and contact.

Recommended flow:

1. Brand mark and name
2. Frameworks dropdown
3. Services dropdown
4. Case studies
5. Insights
6. About
7. Contact CTA

Design notes:

- Keep header calm and sticky.
- Avoid a bulky nav.
- Dropdowns should feel curated, not like a plain list.
- Consider a small “Start here” CTA that opens/contact-links to services or contact.

### Footer

Purpose: reinforce trust and provide utility.

Recommended content:

- Firm positioning
- Framework links
- Service links
- Contact links
- Short credibility statement

Design notes:

- Footer can feel like a closing blueprint panel.
- Avoid overloading it with too many equal-weight links.

## Page Inventory

Public pages currently in the page system:

- `/` Home
- `/services`
- `/services/gap-assessment`
- `/services/risk-documentation`
- `/services/implementation-support`
- `/services/internal-audit`
- `/services/certification-audit-support`
- `/services/ongoing-maintenance`
- `/frameworks/iso-9001`
- `/frameworks/iso-14001`
- `/frameworks/iso-45001`
- `/frameworks/ndis-practice-standards`
- `/frameworks/aged-care-quality-standards`
- `/case-studies`
- `/case-studies/fabrication-iso-9001-tender-readiness`
- `/case-studies/logistics-iso-45001-gap-plan`
- `/case-studies/aged-care-quality-standards-maintenance`
- `/insights`
- `/about-us`
- `/contact-us`

Internal/demo page:

- `/website-ui-demo` is only for testing section styles. It should not guide production navigation.

## Home Page Flow

### Purpose

Introduce the firm and guide visitors into the right path: frameworks, services, or enquiry.

### Visitor Question

“Can this firm help us get audit-ready without making compliance harder?”

### Recommended Page Flow

1. **Hero: Clear promise**
   - Headline should explain the offer plainly.
   - Support copy should mention ISO consulting, audit readiness, evidence, and practical management systems.
   - Primary CTA: Plan a consultation.
   - Secondary CTA: Explore services.

2. **Guided starting points**
   - Instead of normal cards, use a “choose your stage” visual.
   - Example stages: “Need to know the gap”, “Need to build the system”, “Need audit support”, “Need ongoing maintenance”.

3. **Pathway overview**
   - Use a vertical pathway from assessment to maintenance.
   - Mark checkpoints with numbered audit stamps.
   - This should be the memorable visual section.

4. **Framework/service bridge**
   - Explain that frameworks are the standards, services are the type of help.
   - This matters because the business architecture separates both.

5. **Proof / outcomes**
   - Show outcomes like “evidence map”, “controlled documents”, “audit action plan”.
   - Use layered document/evidence visuals rather than plain stat cards.

6. **Contact section**
   - Short, direct, and low friction.

### Design Opportunities

- Hero background can feel like a blueprint or compliance map.
- Use a “path down the page” to guide the user.
- Avoid showing too many cards in the first viewport.

## Services Overview Page Flow

### Purpose

Help visitors understand what the firm actually offers and which service fits their situation.

### Visitor Question

“Which service do I need, and what do I get from it?”

### Recommended Page Flow

1. **Hero: Service lifecycle**
   - Explain that services cover the full compliance lifecycle.
   - CTA: Start with a gap review.

2. **Service decision guide**
   - Use a maturity/pathway layout instead of equal cards.
   - Suggested route:
     - Not sure where you stand -> Gap Assessment
     - Risks/documents are messy -> Risk Documentation
     - Need to build the system -> Implementation Support
     - Need to test readiness -> Internal Audit
     - Audit is coming -> Certification Audit Support
     - Already certified -> Ongoing Maintenance

3. **Service details summary**
   - Each service should include:
     - Best for
     - What happens
     - What you receive
     - Link to detail page

4. **How services connect**
   - Use a vertical pathway or process map.
   - This should show that services can be used individually or combined.

5. **Customer outcomes**
   - Show practical outputs: action plan, registers, policies, audit evidence, maintenance calendar.

6. **FAQ**
   - Explain that not every client needs every service.
   - Explain that existing documents can be reused.

7. **CTA**
   - “Not sure where to start?”

### Design Opportunities

- Make this page the main navigation hub.
- Use a service pathway/maturity map instead of a card grid.
- Consider an interactive “current state” selector in a later phase.

## Individual Service Page Template

Applies to:

- `/services/gap-assessment`
- `/services/risk-documentation`
- `/services/implementation-support`
- `/services/internal-audit`
- `/services/certification-audit-support`
- `/services/ongoing-maintenance`

### Purpose

Explain one service in enough detail that a customer understands the practical offer.

### Visitor Question

“What exactly happens if we buy this service?”

### Recommended Page Flow

1. **Hero: Service name and plain-English outcome**
   - Avoid generic consulting language.
   - Say what problem the service solves.

2. **Problem / fit section**
   - “This is useful when…”
   - List real scenarios.

3. **What is included**
   - Use a deliverables layout, not generic cards.
   - Examples:
     - Evidence map
     - Risk register
     - Policy set
     - Internal audit report
     - Corrective action tracker
     - Maintenance calendar

4. **How it works**
   - Use the vertical pathway visual.
   - 4 steps maximum.
   - Each step should be short and concrete.

5. **What you have at the end**
   - This is important.
   - The customer should understand the end state.

6. **Related services**
   - Show what usually comes before or after this service.
   - Example: Gap Assessment -> Implementation Support -> Internal Audit.

7. **CTA**
   - Ask for framework, deadline, and current state.

### Service-Specific Content Direction

#### Gap Assessment

Focus:

- Current-state review
- Gap and risk list
- Prioritised action plan

End state:

- Customer knows what is missing, what matters most, and what to do next.

#### Risk Documentation

Focus:

- Risk registers
- Obligations
- Controls
- Action tracking

End state:

- Customer has a usable risk/control structure connected to evidence.

#### Implementation Support

Focus:

- Policies
- Procedures
- Registers
- Responsibilities
- Review routines

End state:

- Customer has a working management system, not just documents.

#### Internal Audit

Focus:

- Audit planning
- Evidence review
- Interviews
- Findings
- Corrective actions

End state:

- Customer knows whether the system is working before external review.

#### Certification Audit Support

Focus:

- Evidence packs
- Audit readiness
- Staff briefing
- Finding responses

End state:

- Customer can face certification activity with organised evidence and clearer confidence.

#### Ongoing Maintenance

Focus:

- Audit calendar
- Management reviews
- Action tracking
- Evidence health checks
- Document updates

End state:

- Customer stays ready between audits instead of rebuilding everything at the last minute.

## Framework Page Template

Applies to:

- `/frameworks/iso-9001`
- `/frameworks/iso-14001`
- `/frameworks/iso-45001`
- `/frameworks/ndis-practice-standards`
- `/frameworks/aged-care-quality-standards`

### Purpose

Explain the standard/framework and connect it to relevant services.

### Visitor Question

“Can you help with this specific framework, and what does support look like?”

### Recommended Page Flow

1. **Hero: Framework name**
   - Make the framework clear in the first viewport.
   - Add one sentence about the business outcome.

2. **Framework explained simply**
   - What the framework covers.
   - Who it is for.
   - Why organisations usually need help.

3. **What support usually covers**
   - Use 3-5 focus areas.
   - Avoid presenting everything as equal cards.
   - Consider a visual “requirement map”.

4. **Common evidence needed**
   - Documents, records, registers, reviews, audits, actions.
   - This helps visitors understand the practical work.

5. **Recommended service pathway**
   - Show which services typically apply to this framework.
   - Example:
     - Gap Assessment
     - Implementation Support
     - Internal Audit
     - Certification Audit Support
     - Ongoing Maintenance

6. **CTA**
   - Ask for current state and audit timing.

### Framework-Specific Direction

#### ISO 9001

Emphasise:

- Quality management
- Process control
- Customer requirements
- Document control
- Internal audit and management review

#### ISO 14001

Emphasise:

- Environmental aspects and impacts
- Legal obligations
- Operational controls
- Monitoring and objectives
- Emergency preparedness

#### ISO 45001

Emphasise:

- Health and safety risk controls
- Worker consultation
- Incident learning
- Competence
- Contractor and operational controls

#### NDIS Practice Standards

Emphasise:

- Registration/readiness
- Participant safeguards
- Policies and practice evidence
- Incident/complaints/risk processes
- Evidence mapping

#### Aged Care Quality Standards

Emphasise:

- Quality review readiness
- Policy refresh
- Evidence organisation
- Improvement actions
- Governance and review rhythm

## Case Studies Listing Page Flow

### Purpose

Show practical examples without exposing client identities.

### Visitor Question

“Have they solved problems like ours?”

### Recommended Page Flow

1. **Hero: Project patterns**
   - Explain that examples are anonymised.

2. **Case study selector**
   - Instead of plain cards, consider a “project file” or “evidence folder” layout.
   - Each item should show:
     - Framework
     - Situation
     - Work delivered
     - Outcome

3. **Pattern summary**
   - Show common project patterns:
     - Tender readiness
     - Audit preparation
     - Evidence cleanup
     - Maintenance rhythm

4. **CTA**
   - Invite the visitor to describe their own situation.

## Individual Case Study Page Template

Applies to:

- `/case-studies/fabrication-iso-9001-tender-readiness`
- `/case-studies/logistics-iso-45001-gap-plan`
- `/case-studies/aged-care-quality-standards-maintenance`

### Purpose

Tell a short, useful project story.

### Visitor Question

“What was the problem, what did you do, and what changed?”

### Recommended Page Flow

1. **Hero: Case study title and framework**
   - Make framework and scenario visible.

2. **Situation**
   - What was happening before support.

3. **Challenge**
   - What made the work difficult or urgent.

4. **Work delivered**
   - Use a timeline or evidence pathway.

5. **Outcome**
   - What the client had at the end.

6. **Related service links**
   - Link to relevant framework and service pages.

7. **CTA**
   - “Have a similar situation?”

### Design Opportunities

- Use an anonymised “project file” visual.
- Use labels like Situation, Gaps, Work, Outcome.
- Avoid large generic cards.

## Insights Page Flow

### Purpose

Merge blog/news into one useful education area.

### Visitor Question

“Can I learn something useful before contacting them?”

### Recommended Page Flow

1. **Hero: Insights**
   - Position as practical notes for audit readiness and system maintenance.

2. **Featured insight**
   - One large highlighted note.

3. **Insight list**
   - Use an editorial list layout rather than cards.
   - Each item should show:
     - Category
     - Title
     - Short explanation
     - Link

4. **Topics**
   - ISO 9001
   - ISO 14001
   - ISO 45001
   - NDIS
   - Aged care
   - Internal audit
   - Maintenance

5. **CTA**
   - Link to services/contact.

## About Page Flow

### Purpose

Build trust and explain the firm’s way of working.

### Visitor Question

“Will this team make compliance clearer and easier to run?”

### Recommended Page Flow

1. **Hero: Firm positioning**
   - Calm, practical compliance partner.

2. **Approach**
   - Explain clarity, pace, and proof.

3. **How the firm works**
   - Use a working-method visual:
     - Translate requirements
     - Build practical tools
     - Prepare evidence
     - Keep the system alive

4. **Values**
   - Clarity
   - Pace
   - Proof

5. **Credibility / outputs**
   - Show types of outputs rather than vague claims.

6. **CTA**
   - Invite a consultation.

### Design Opportunities

- Avoid a generic “About us” wall of text.
- Use diagrams and method visuals.
- Make the firm feel calm, senior, and practical.

## Contact Page Flow

### Purpose

Collect useful enquiry information while making the user feel guided.

### Visitor Question

“What do I need to tell them so they can help me?”

### Recommended Page Flow

1. **Hero: Speak with a consultant**
   - Reassure the visitor that they do not need perfect information.

2. **Before we talk**
   - Show what details help:
     - Framework or goal
     - Current state
     - Timeline

3. **Contact form**
   - Fields should stay clear:
     - Name
     - Email
     - Phone
     - Company
     - Framework
     - Service
     - Company size
     - Current compliance state
     - Driver for need
     - Message

4. **What happens next**
   - Show a short 3-step post-submit flow:
     - Review enquiry
     - Clarify scope
     - Recommend next step

### Design Opportunities

- Make the form feel like guided intake, not a generic form.
- Consider grouping fields into sections.
- Use a side panel explaining what each choice means.

## Suggested Production Design System

### Section Types

The current page system supports these public section types:

- hero
- richText
- featureGrid
- cardGrid
- metricStrip
- processTimeline
- insightList
- standardsInfographic
- differenceWheel
- testimonialSlider
- faq
- cta
- contactForm

Designers should create visual treatments for each section type, but they should not all look like cards.

### Recommended Component Treatments

Hero:

- Large but controlled.
- Strong first signal of the page topic.
- Blueprint / pathway / evidence visual.

Process timeline:

- Main signature component.
- Vertical pathway with marked steps.
- Should feel like movement from confusion to audit readiness.

Feature grid:

- Use as structured proof points.
- Avoid heavy boxed cards.
- Consider numbered checkpoints or horizontal evidence strips.

Card grid:

- Use sparingly.
- Better for navigation than explanation.
- Consider asymmetrical editorial panels.

Metric strip:

- Use as a signal band, not oversized number cards.

FAQ:

- Accordion or clean editorial list.
- Keep it calm and readable.

Contact form:

- Guided intake.
- Group fields logically.
- Make “framework” and “service” visibly distinct.

## Designer Deliverables Needed

Please request designs for:

1. Home page
2. Services overview page
3. Individual service page template
4. Framework page template
5. Case studies listing page
6. Individual case study page template
7. Insights listing page
8. About page
9. Contact page
10. Global header and footer
11. Mobile versions for all major templates

The service and framework templates can be reused across many pages, but each should allow enough variation for page-specific content.

## Implementation Notes For Later

The site is server-rendered Laravel Blade. Public pages are stored in the `pages` table as JSON sections and rendered through:

- `resources/views/site/page.blade.php`
- `resources/views/site/section.blade.php`
- `resources/views/layouts/site.blade.php`

When designs are ready, implementation should update the existing Blade/CSS system rather than replacing it with React or a new frontend architecture.
