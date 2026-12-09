# Executive summary · VulnFollowUp

**To:** Risk and Compliance Manager
**From:** VulnFollowUp team
**Date:** December 2026
**Subject:** Current vulnerability and third-party risk position

## Purpose

VulnFollowUp is an internal platform that helps our organisation record ICT assets and vulnerabilities, assign remediation owners, and provide evidence of the actions taken. It supports the operational resilience requirements of Regulation (EU) 2022/2554 (DORA) without claiming legal certification.

## Current position

The demonstration dataset contains 24 vulnerabilities affecting 8 assets and 5 ICT providers.

| Indicator | Value | Reading |
| --- | ---: | --- |
| Total vulnerabilities | 24 | Full inventory for the demo |
| Open or pending remediation | 16 | Still require action |
| Critical vulnerabilities | 3 | Immediate attention |
| High vulnerabilities | 7 | Priority attention |
| Resolved or closed | 8 | Evidence available |
| ICT providers | 5 | 2 classified as critical |
| Overdue provider reviews | 2 | Contract review required |

The most severe open items are remote code execution in the payment gateway, SQL injection in the customer portal, and insecure deserialisation in the reporting service. All three have a CVSS Base score above 9.0 and an assigned owner.

## Actions recommended

1. **Immediate (0-7 days):** remediate the three critical vulnerabilities and record the evidence in VulnFollowUp.
2. **Short term (7-30 days):** review the two overdue provider contracts and request remediation plans from critical providers.
3. **Medium term (30-90 days):** complete the remaining high-severity items, verify the assigned due dates, and export a monthly CSV/HTML report for the risk committee.
4. **Governance:** keep the audit log and review role assignments quarterly.

## Business value

VulnFollowUp turns scattered security information into a traceable register. It answers four questions quickly: which assets are affected, how severe each risk is, who is responsible, and what evidence proves the remediation. This reduces manual reporting effort and improves the quality of the information provided to clients and supervisors.

## Limitations

The current version is a defensive management tool. It does not scan networks or exploit vulnerabilities, and the demo uses synthetic data. The Android client and a Java backend are outside the scope of this delivery and are documented as future work.
