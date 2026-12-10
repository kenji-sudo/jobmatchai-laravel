<?php

namespace App\Services\Career;

use App\Support\AcademicPrograms;

/** Educational catalog only (port of C# CareerExamples): never enters the employer, application or verification data. */
final class CareerExamples
{
    private static ?array $items = null;

    /** @return array<int, array{program:string,title:string,type:string,location:string,skills:array}> */
    public static function all(): array
    {
        if (self::$items !== null) {
            return self::$items;
        }
        $types = ['FullTime', 'FullTime', 'PartTime', 'PartTime', 'Internship', 'Internship', 'FullTime', 'FullTime', 'PartTime', 'Internship'];
        $items = [];
        foreach (self::SOURCE as [$program, $titles, $skills, $extra, $roleSkills]) {
            foreach (array_merge($titles, $extra) as $i => $title) {
                $items[] = ['program' => $program, 'title' => $title, 'type' => $types[$i], 'location' => $i % 2 === 0 ? 'Quezon City' : 'Metro Manila', 'skills' => $roleSkills[$i] ?? $skills];
            }
        }

        return self::$items = $items;
    }

    public static function search(?string $program = null, ?string $type = null, ?string $query = null, ?string $where = null): array
    {
        $match = fn (string $v, ?string $t) => trim((string) $t) === '' || stripos($v, trim($t)) !== false;
        return array_values(array_filter(self::all(), fn ($x) => (trim((string) $program) === '' || AcademicPrograms::same($x['program'], $program))
            && (trim((string) $type) === '' || strcasecmp($x['type'], $type) === 0) && $match($x['location'], $where)
            && $match($x['title'].' '.AcademicPrograms::label($x['program']).' '.implode(' ', $x['skills']), $query)));
    }

    private const SOURCE = [
        ["BSIT", ["QA Analyst", "Systems Support Associate", "Website Content Assistant", "IT Helpdesk Assistant", "Software Testing Intern", "Network Operations Intern"], ["API Integration", "Software Testing", "IT Asset Management"], ["Junior Web Developer", "Data Support Associate", "Computer Lab Assistant", "IT Project Intern"], [["Software Testing", "Test Case Design", "Bug Reporting"], ["Systems Administration", "Troubleshooting", "IT Asset Management"], ["Content Management", "HTML", "Digital Documentation"], ["IT Helpdesk", "Troubleshooting", "Customer Support"], ["Software Testing", "Test Case Design", "Bug Reporting"], ["Networking", "Network Monitoring", "TCP/IP"], ["HTML", "CSS", "JavaScript", "API Integration"], ["SQL", "Data Entry", "Data Validation"], ["Computer Maintenance", "IT Asset Management", "Technical Support"], ["Project Documentation", "Task Tracking", "Team Collaboration"]]],
        ["BSBA", ["Business Operations Associate", "Marketing Coordinator", "Sales Support Assistant", "Market Research Assistant", "Business Development Intern", "Operations Planning Intern"], ["Business Operations", "Market Research", "Sales Administration"], ["Customer Success Associate", "Purchasing Assistant", "Retail Support Assistant", "Finance Operations Intern"], []],
        ["BSHM", ["Guest Services Associate", "Banquet Operations Coordinator", "Cafe Service Assistant", "Events Support Assistant", "Hotel Operations Intern", "Catering Operations Intern"], ["Guest Relations", "Event Coordination", "Hospitality Operations"], ["Front Office Coordinator", "Food Service Supervisor Trainee", "Restaurant Service Assistant", "Housekeeping Operations Intern"], []],
        ["BSTM", ["Travel Operations Associate", "Tour Services Coordinator", "Booking Support Assistant", "Travel Content Assistant", "Tour Operations Intern", "Travel Documentation Intern"], ["Travel Documentation", "Itinerary Planning", "Tour Operations"], ["Reservations Associate", "Travel Service Coordinator", "Visitor Services Assistant", "Destination Marketing Intern"], []],
        ["BSN", ["Healthcare Records Associate", "Patient Services Coordinator", "Clinic Reception Assistant", "Health Records Assistant", "Hospital Administration Intern", "Supervised Nursing Education Practicum"], ["Health Records Management", "Medical Terminology", "Clinical Documentation"], ["Health Program Associate", "Medical Office Coordinator", "Clinic Records Clerk", "Community Health Education Intern"], []],
        ["BSPsych", ["People Operations Associate", "Research Project Coordinator", "Survey Data Assistant", "Recruitment Scheduling Assistant", "People Operations Intern", "Behavioral Research Intern"], ["Interview Scheduling", "Research Methods", "Employee Engagement"], ["HR Associate", "Research Support Associate", "Training Support Assistant", "Organizational Development Intern"], []],
        ["BSA", ["Accounts Payable Associate", "Payroll Associate", "Invoice Processing Assistant", "Accounting Records Assistant", "Audit Support Intern", "Finance Operations Intern"], ["Accounts Reconciliation", "Payroll Administration", "Invoice Processing"], ["Junior Bookkeeper", "Finance Records Associate", "Billing Assistant", "Tax Documentation Intern"], []],
        ["BSMT", ["Laboratory Records Associate", "Laboratory Supply Coordinator", "Lab Inventory Assistant", "Laboratory Data Assistant", "Laboratory Administration Intern", "Supervised Laboratory Quality Practicum"], ["Specimen Documentation", "Laboratory Inventory", "Quality Documentation"], ["Laboratory Quality Records Associate", "Health Data Coordinator", "Specimen Records Assistant", "Laboratory Safety Intern"], []],
        ["BSPHARM", ["Pharmacy Inventory Associate", "Pharmaceutical Supply Coordinator", "Pharmacy Stock Assistant", "Supply Records Assistant", "Pharmacy Administration Intern", "Supervised Pharmacy Inventory Practicum"], ["Pharmaceutical Inventory", "Stock Documentation", "Supply Chain Records"], ["Pharmacy Records Associate", "Inventory Control Coordinator", "Stock Records Clerk", "Pharmacy Logistics Intern"], []],
        ["BSPT", ["Rehabilitation Services Associate", "Therapy Operations Coordinator", "Therapy Reception Assistant", "Accessibility Program Assistant", "Rehabilitation Administration Intern", "Supervised Therapy Observation Practicum"], ["Rehabilitation Documentation", "Appointment Coordination", "Accessibility Support"], ["Rehabilitation Records Associate", "Patient Scheduling Coordinator", "Therapy Office Assistant", "Rehabilitation Services Intern"], []],
        ["BSRT", ["Imaging Records Associate", "Radiology Operations Coordinator", "Imaging Scheduling Assistant", "Imaging Inventory Assistant", "Radiology Administration Intern", "Supervised Imaging Observation Practicum"], ["Imaging Documentation", "Records Indexing", "Equipment Inventory"], ["Imaging Data Associate", "Diagnostic Office Coordinator", "Imaging Reception Assistant", "Radiology Records Intern"], []],
        ["BSND", ["Food Service Operations Associate", "Nutrition Program Coordinator", "Menu Records Assistant", "Food Inventory Assistant", "Food Service Administration Intern", "Supervised Nutrition Education Practicum"], ["Menu Documentation", "Food Inventory", "Food Safety Records"], ["Food Quality Records Associate", "Nutrition Services Coordinator", "Kitchen Records Assistant", "Community Nutrition Education Intern"], []],
        ["BPA", ["Program Administration Associate", "Community Program Coordinator", "Records Support Assistant", "Community Outreach Assistant", "Public Service Operations Intern", "Program Documentation Intern"], ["Records Administration", "Program Coordination", "Public Service Documentation"], ["Public Records Associate", "Community Services Coordinator", "Office Records Assistant", "Public Administration Intern"], []],
        ["BSBIO", ["Research Operations Associate", "Science Project Coordinator", "Field Data Assistant", "Literature Review Assistant", "Research Documentation Intern", "Supervised Biology Fieldwork Intern"], ["Research Documentation", "Field Data Collection", "Scientific Literature Review"], ["Science Records Associate", "Environmental Project Coordinator", "Research Records Assistant", "Science Outreach Intern"], []],
        ["OTHER", ["Office Operations Associate", "Service Operations Coordinator", "Document Processing Assistant", "Customer Operations Assistant", "Office Administration Intern", "Service Operations Intern"], ["Office Coordination", "Customer Operations", "Digital Documentation"], ["Administrative Associate", "Customer Service Associate", "Office Support Assistant", "General Operations Intern"], []],
    ];
}
