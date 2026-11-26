import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import axios from "axios";
import { api } from "@/api/client";

const fields = {
    version: "Version",
    latest_build: "Latest build",
    minimum_supported_build: "Minimum supported build",
    update_url: "Update URL (HTTPS)",
    release_note: "Release note",
};
type Field = keyof typeof fields;
type Release = Record<Field, string | number>;
type Releases = { draft: Release | null; published: Release | null };
const empty: Release = { version: "", latest_build: "", minimum_supported_build: 1, update_url: "", release_note: "" };
const inputClass = "mt-1 block w-full rounded-lg border p-2";
const buttonClass = "rounded-lg border px-4 py-2 disabled:opacity-50";

function ReleaseEditor({ channel }: { channel: string }) {
    const client = useQueryClient();
    const path = "/admin/settings/app-updates/" + channel;
    const key = ["app-updates", channel];
    const query = useQuery({
        queryKey: key,
        queryFn: async () => (await api.get<{ data: Releases }>(path)).data.data,
    });
    const [edited, setEdited] = useState<Release | null>(null);
    const values = edited ?? query.data?.draft ?? empty;
    const action = useMutation({
        mutationFn: async (operation: "save" | "publish" | "unpublish") => {
            if (operation === "save") return (await api.put(path, values)).data.data as Releases;
            if (operation === "publish") return (await api.post(path + "/publish")).data.data as Releases;
            return (await api.delete(path + "/publish")).data.data as Releases;
        },
        onSuccess: (data, operation) => {
            client.setQueryData(key, data);
            if (operation === "save") setEdited(null);
        },
    });
    if (query.isError) return <button onClick={() => query.refetch()}>Unable to load release. Retry</button>;
    if (!query.data) return <p>Loading release…</p>;
    const published = query.data.published;
    return <form onSubmit={event => { event.preventDefault(); action.mutate("save"); }}>
        <p className="mb-4">{published ? `Published version ${published.version} (build ${published.latest_build})` : "No published update"}</p>
        <fieldset disabled={action.isPending} className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
                {(Object.keys(fields) as Field[]).map(field => <label key={field}>{fields[field]}
                    <input className={inputClass} type={field.endsWith("build") ? "number" : field === "update_url" ? "url" : "text"}
                        required={field !== "release_note"} min={1} max={field === "minimum_supported_build" ? values.latest_build : undefined}
                        value={values[field] ?? ""} onChange={event => {
                            setEdited({ ...values, [field]: event.target.value });
                            action.reset();
                        }} />
                </label>)}
            </div>
            <p className="text-sm">Users below the minimum build must update. Users below the latest build can update later.</p>
            <div className="flex flex-wrap gap-2">
                <button className={buttonClass} type="submit">Save draft</button>
                <button className={buttonClass} type="button" disabled={!query.data.draft || !!edited} onClick={() => action.mutate("publish")}>Publish saved draft</button>
                <button className={buttonClass} type="button" disabled={!published} onClick={() => action.mutate("unpublish")}>Unpublish</button>
            </div>
        </fieldset>
        {action.isSuccess && <p role="status">{({ save: "Draft saved.", publish: "Update published.", unpublish: "Update unpublished." })[action.variables]}</p>}
        {action.isError && <p role="alert">{axios.isAxiosError(action.error) && action.error.response?.data?.message || "Unable to update release."}</p>}
    </form>;
}

export default function AppUpdates() {
    const [channel, setChannel] = useState("ios");
    return <section className="space-y-4 rounded-xl border bg-white p-6">
        <h2 className="text-lg font-semibold">App Updates</h2>
        <label className="block max-w-xs">Distribution channel
            <select className={inputClass} value={channel} onChange={event => setChannel(event.target.value)}>
                <option value="ios">iOS App Store</option>
                <option value="android">Google Play</option>
                <option value="android-apk">Android APK</option>
            </select>
        </label>
        <ReleaseEditor key={channel} channel={channel} />
    </section>;
}
