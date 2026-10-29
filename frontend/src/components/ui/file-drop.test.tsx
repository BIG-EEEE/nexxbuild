import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { FILE_LIMITS, FileDrop, formatBytes, rejectReason } from "./file-drop";

const file = (name: string, size = 100, type = "application/pdf") =>
  new File([new Uint8Array(size)], name, { type });

describe("rejectReason", () => {
  it("accepts the listed types and refuses others, empty and oversized files", () => {
    expect(rejectReason({ name: "brief.PDF", size: 10 })).toBeNull();
    expect(rejectReason({ name: "photo.jpeg", size: 10 })).toBeNull();
    expect(rejectReason({ name: "run.exe", size: 10 })).toMatch(/not accepted/);
    expect(rejectReason({ name: "noextension", size: 10 })).toMatch(/not accepted/);
    expect(rejectReason({ name: "big.pdf", size: FILE_LIMITS.maxBytes + 1 })).toMatch(
      /larger than/,
    );
    expect(rejectReason({ name: "empty.pdf", size: 0 })).toMatch(/empty/);
  });

  it("formats sizes for people", () => {
    expect(formatBytes(512)).toBe("512 B");
    expect(formatBytes(2048)).toBe("2 KB");
    expect(formatBytes(5 * 1024 * 1024)).toBe("5.0 MB");
  });
});

describe("FileDrop", () => {
  it("has a labelled native file input that is optional and takes several files", () => {
    render(<FileDrop />);
    const input = screen.getByLabelText(/Attach a file/);
    expect(input).toHaveAttribute("type", "file");
    expect(input).toHaveAttribute("multiple");
    expect(screen.getByText("(optional)")).toBeInTheDocument();
    expect(input).toHaveAccessibleDescription(/Up to 5 files/);
  });

  it("lists chosen files, lets each be removed and announces the change", async () => {
    render(<FileDrop />);
    const input = screen.getByLabelText(/Attach a file/);
    await userEvent.upload(input, [file("brief.pdf"), file("notes.txt", 50, "text/plain")]);
    const list = screen.getByRole("list", { name: "Attached files" });
    expect(list.querySelectorAll("li")).toHaveLength(2);
    expect(screen.getByText(/2 files attached/)).toBeInTheDocument();
    await userEvent.click(screen.getByRole("button", { name: "Remove brief.pdf" }));
    expect(list.querySelectorAll("li")).toHaveLength(1);
    expect(screen.getByText(/brief.pdf removed/)).toBeInTheDocument();
  });

  it("explains refused files in words and still keeps the good ones", async () => {
    render(<FileDrop />);
    const input = screen.getByLabelText(/Attach a file/);
    await userEvent.upload(
      input,
      [file("ok.pdf"), file("virus.exe", 10, "application/octet-stream")],
      { applyAccept: false },
    );
    expect(screen.getByRole("alert")).toHaveTextContent(
      "virus.exe: this file type is not accepted.",
    );
    expect(
      screen.getByRole("list", { name: "Attached files" }).querySelectorAll("li"),
    ).toHaveLength(1);
  });

  it("never takes more than the limit", async () => {
    render(<FileDrop />);
    const input = screen.getByLabelText(/Attach a file/);
    const many = Array.from({ length: FILE_LIMITS.maxFiles + 2 }, (_, i) =>
      file(`f${i}.pdf`, 10 + i),
    );
    await userEvent.upload(input, many);
    expect(
      screen.getByRole("list", { name: "Attached files" }).querySelectorAll("li"),
    ).toHaveLength(FILE_LIMITS.maxFiles);
    expect(screen.getByRole("alert")).toHaveTextContent(/no more than 5 files/);
  });
});
