import Link from "next/link";
import { EventForm } from "@/components/admin/EventForm";

export default function NewEvent() {
  return (
    <div className="space-y-4">
      <Link href="/admin/events" className="text-sm text-blue">← Events</Link>
      <h1 className="h2">New event</h1>
      <div className="card"><EventForm /></div>
    </div>
  );
}
