import { requireUser } from "@/lib/auth";
import { updateProfile, changePassword } from "@/app/actions/portal";
import { ActionForm } from "@/components/FormState";

export default async function Profile() {
  const u = await requireUser("/portal/profile");
  const m = u.member;
  return (
    <div className="space-y-6">
      <h1 className="h2">Profile & settings</h1>
      <div className="card">
        <ActionForm action={updateProfile} className="grid gap-4 sm:grid-cols-2">
          <div><label className="label">Your name</label><input name="name" defaultValue={u.name} className="input" /></div>
          <div><label className="label">Email</label><input value={u.email} disabled className="input bg-paper" /></div>
          {m && (
            <>
              <div><label className="label">Company</label><input name="companyName" defaultValue={m.companyName} className="input" /></div>
              <div><label className="label">Industry</label><input name="industry" defaultValue={m.industry} className="input" /></div>
              <div><label className="label">Phone</label><input name="phone" defaultValue={m.phone} className="input" /></div>
              <div><label className="label">City</label><input name="city" defaultValue={m.city} className="input" /></div>
              <div className="sm:col-span-2"><label className="label">Website</label><input name="website" defaultValue={m.website} className="input" /></div>
              <div className="sm:col-span-2"><label className="label">About your business (shown in the directory)</label><textarea name="bio" defaultValue={m.bio} rows={4} className="input" /></div>
              <label className="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="showInDirectory" defaultChecked={m.showInDirectory} /> Show my business in the member directory</label>
            </>
          )}
          <button className="btn-primary sm:col-span-2 sm:justify-self-start">Save profile</button>
        </ActionForm>
      </div>
      <div className="card max-w-md">
        <h2 className="h3 mb-3">Change password</h2>
        <ActionForm action={changePassword}>
          <input name="current" type="password" placeholder="Current password" required className="input" />
          <input name="password" type="password" placeholder="New password (8+ characters)" required minLength={8} className="input" />
          <button className="btn-outline">Update password</button>
        </ActionForm>
      </div>
    </div>
  );
}
