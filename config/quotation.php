<?php

/*
 * Content of the 2nd page of every quotation PDF (work process + terms).
 * Edit the texts here; set QUOTATION_INCLUDE_TERMS=false in .env to hide the page.
 */
return [
    'include_terms' => (bool) env('QUOTATION_INCLUDE_TERMS', true),

    'processes' => [
        [
            'title' => 'Social Media Package',
            'steps' => [
                ['Contract', 'The client has chosen the desired package and signed the contract.'],
                ['Advance Payment', 'Due to the nature of the services, full advance payment is required to start the project.'],
                ['Visual Concept', "We set up the visual concept of your brand's social media as a guideline for the project."],
                ['Design & Development', 'Our team creates the plan, strategies, designs and copywriting for the project.'],
                ['Execution', "The plan is put into action by our team on your brand's social media account."],
                ['Report', 'A report and evaluation of the project is released at the end of every month.'],
            ],
        ],
        [
            'title' => 'Per Project',
            'steps' => [
                ['Initiation', 'The client defines and interprets the details of the request.'],
                ['Quotation', 'Our team sends you the estimation for your requested project.'],
                ['Advance Payment', 'Due to the nature of the services, full advance payment is required to start the project.'],
                ['Brief', 'A description of the key elements and detailed requirements of the project.'],
                ['Execution', 'The brief and the plan are put into action by our team.'],
                ['Completion', 'We release the final deliverables of the project to the client.'],
            ],
        ],
    ],

    'terms' => [
        ['Revisions', 'The services include 1x major revision and 2x minor revisions. No photo/video shoot revisions.'],
        ['Monthly Services', 'The services of our social media packages are provided per month and cannot be accumulated.'],
        ['Contract Period', 'Our social media packages come with a minimum of 3 months contract.'],
    ],
];
