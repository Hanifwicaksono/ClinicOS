export function bookingSelection(doctors, initial = {}) {
    return {
        doctors,
        doctorId: String(initial.doctor_id ?? ''), serviceId: String(initial.service_id ?? ''),
        scheduleId: String(initial.doctor_schedule_id ?? ''), date: initial.appointment_date ?? '',
        get selectedDoctor() { return this.doctors.find(doctor => String(doctor.id) === String(this.doctorId)); },
        get selectedSchedule() { return (this.selectedDoctor?.schedules ?? []).find(schedule => String(schedule.id) === String(this.scheduleId)); },
        // A service without branches is offered everywhere; the server re-checks this on save.
        get availableServices() {
            const branch = this.selectedSchedule?.branch;
            return (this.selectedDoctor?.services ?? []).filter(service => branch == null
                || ! (service.branches ?? []).length || service.branches.includes(branch));
        },
        get availableSchedules() {
            const day = this.date ? new Date(`${this.date}T00:00:00Z`).getUTCDay() : null;
            return (this.selectedDoctor?.schedules ?? []).filter(schedule => (day === null || Number(schedule.day) === day)
                && ! (schedule.blocked_dates ?? []).includes(this.date));
        },
    };
}

if (typeof window !== 'undefined') window.bookingSelection = bookingSelection;
