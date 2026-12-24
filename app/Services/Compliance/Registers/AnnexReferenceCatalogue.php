<?php

namespace App\Services\Compliance\Registers;

/** Original Achieve review prompts; reference identifiers only, not ISO normative text. */
class AnnexReferenceCatalogue
{
    public const RELEASE = '2026.12.1';

    public static function entries(): array
    {
        $groups = [5 => ['Organisational', [
            'Who owns security direction and its communication?', 'Who has accountable security responsibilities?', 'Which duties require independent oversight?', 'How does management reinforce security expectations?', 'Who liaises with relevant public authorities?', 'Which professional security communities inform decisions?', 'How are threat observations evaluated?', 'How is security considered during projects?', 'Which information and associated assets are tracked?', 'What use of organisational resources is permitted?', 'How are resources returned when access ends?', 'How are information sensitivity levels chosen?', 'How are sensitivity markings communicated?', 'How are information transfers protected?', 'What governs access decisions?', 'How are identities created and maintained?', 'How are authentication secrets protected?', 'How are access entitlements reviewed?', 'How are supplier risks evaluated?', 'What security terms are agreed with suppliers?', 'How are technology supply-chain dependencies assessed?', 'How are supplier service changes monitored?', 'Who oversees cloud responsibilities and exit?', 'How are incident response roles prepared?', 'How are reported events triaged?', 'How are confirmed incidents coordinated?', 'How are incident lessons acted on?', 'How is evidence preserved for investigation?', 'How is security maintained during disruption?', 'How is technology recovery readiness assessed?', 'Which external obligations affect security?', 'How are intellectual-property obligations respected?', 'How are important records protected?', 'How is personal information handled responsibly?', 'Who provides independent security assurance?', 'How is adherence to internal requirements checked?', 'Which operating instructions need controlled documentation?']],
            6 => ['People', [
                'What checks support trusted recruitment?', 'What security expectations accompany employment?', 'How are staff competence and awareness maintained?', 'How are security misconduct concerns handled?', 'What responsibilities continue after role departure?', 'Where are confidentiality commitments recorded?', 'How is working away from offices protected?', 'How can people report security concerns?']],
            7 => ['Physical', [
                'Where are protective site boundaries needed?', 'How is physical entry authorised?', 'How are offices and working spaces protected?', 'How is physical activity monitored appropriately?', 'Which environmental threats affect facilities?', 'What rules apply in sensitive working areas?', 'How are unattended papers and displays protected?', 'Where is equipment positioned and protected?', 'How are off-site assets safeguarded?', 'How is removable information media controlled?', 'Which utilities require continuity protection?', 'How is communications cabling protected?', 'How is equipment maintenance controlled?', 'How is information removed before disposal or reuse?']],
            8 => ['Technological', [
                'How are user devices protected?', 'How are elevated privileges governed?', 'How is access to information restricted?', 'Who may access development source materials?', 'How is authentication strength selected?', 'How are capacity constraints anticipated?', 'How are malicious-code risks addressed?', 'How are technical weaknesses tracked and remediated?', 'How are secure configurations maintained?', 'How is information deleted when appropriate?', 'Where is obscuring sensitive data necessary?', 'How are unauthorised information disclosures detected?', 'How are reliable recovery copies maintained?', 'Where is service redundancy justified?', 'Which activity logs support investigation?', 'How are system observations monitored?', 'How are trustworthy timestamps maintained?', 'How are powerful system utilities controlled?', 'How is software installation authorised?', 'How are networks protected and managed?', 'Which network-service responsibilities are agreed?', 'Where should network traffic be separated?', 'How is risky web access managed?', 'Which cryptographic protections and keys are needed?', 'How is security integrated into development work?', 'Which application security requirements are established?', 'How are secure design principles applied?', 'How is secure coding supported?', 'How are security checks performed before acceptance?', 'How is commissioned development overseen?', 'How are development and production environments separated?', 'How are technical changes authorised and verified?', 'How is information used in testing protected?', 'How are assurance tests kept safe for live services?']]];
        $rows = [];
        foreach ($groups as $number => [$theme,$prompts]) {
            foreach ($prompts as $i => $prompt) {
                $rows[] = ['control_key' => 'A.'.$number.'.'.($i + 1), 'theme' => $theme, 'description' => $prompt];
            }
        }

        return $rows;
    }
}
