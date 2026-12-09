"use client";
import { useActionState } from "react";

export type FormResult = { error?: string; ok?: string } | null;

/** Wraps a server action form and shows its error/success message. */
export function ActionForm({
  action,
  children,
  className = "space-y-4",
}: {
  action: (prev: FormResult, fd: FormData) => Promise<FormResult>;
  children: React.ReactNode;
  className?: string;
}) {
  const [state, formAction, pending] = useActionState(action, null);
  return (
    <form action={formAction} className={className}>
      {state?.error && <div className="rounded-md border border-red/30 bg-red/5 px-3 py-2 text-sm text-red">{state.error}</div>}
      {state?.ok && <div className="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-900">{state.ok}</div>}
      <fieldset disabled={pending} className="contents">
        {children}
      </fieldset>
    </form>
  );
}
