/**
 * Cargo/trip rule errors come back from the API as plain English sentences
 * (CargoStateException), not translation keys. This maps them to our keys.
 */
const EXACT: Record<string, string> = {
  'Only a draft or published trip job can be cancelled.': 'cargo_state.cancel_state',
  'Only a draft or published trip job can be edited.': 'cargo_state.edit_state',
  'Only a draft trip job can be published.': 'cargo_state.publish_state',
  'Only a pending application can be accepted.': 'cargo_state.pending_only',
  'Only a pending application can be rejected.': 'cargo_state.pending_only',
  'That vehicle does not belong to your carrier account.': 'cargo_state.vehicle_not_owned',
  'That vehicle is in repair.': 'cargo_state.vehicle_in_repair',
  'This application does not belong to your carrier account.': 'cargo_state.not_yours',
  'This trip job does not belong to your carrier account.': 'cargo_state.not_yours',
  'This driver already has another active cargo/trip.': 'cargo_state.driver_busy',
  'This trip job is no longer open.': 'cargo_state.job_closed',
  'This trip job is no longer accepting applications.': 'cargo_state.job_closed',
  'That driver is not an active employee of your carrier account.': 'cargo_state.driver_not_employee',
  'That driver already has another active cargo/trip.': 'cargo_state.driver_busy',
  'Only a freshly assigned assignment can be confirmed.': 'cargo_state.assignment_confirm_state',
  'This assignment is no longer active.': 'cargo_state.assignment_inactive',
  'This assignment does not belong to your carrier account.': 'cargo_state.not_yours',
  'EGS loads are unavailable right now': 'cargo_state.egs_unavailable',
}

export function domainMessageKey(message: string): string | null {
  if (EXACT[message]) return EXACT[message]!
  if (message.startsWith('A one-trip job requires')) return 'cargo_state.external_required'
  return null
}
