import { act, fireEvent, render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { createRef } from "react";
import { PauseControl } from "@/components/motion/pause-control";
import { MobileMenu } from "@/components/navigation/mobile-menu";
import { ThemeToggle } from "@/components/theme/theme-toggle";
import { Button, ButtonLink } from "@/components/ui/button";
import { FormField, Input } from "@/components/ui/form-field";
import { EmptyState, ErrorState } from "@/components/ui/states";
import { THEME_STORAGE_KEY } from "@/lib/theme";
import { primaryNav } from "@/config/navigation";

beforeEach(() => {
  document.documentElement.dataset.theme = "dark";
  delete document.documentElement.dataset.motion;
  localStorage.clear();
  document.body.style.overflow = "";
});

describe("Button", () => {
  it("is a real button, defaults to type=button and honours disabled", async () => {
    const onClick = vi.fn();
    render(
      <Button onClick={onClick} disabled>
        Send
      </Button>,
    );
    const button = screen.getByRole("button", { name: "Send" });
    expect(button).toHaveAttribute("type", "button");
    expect(button).toBeDisabled();
    await userEvent.click(button);
    expect(onClick).not.toHaveBeenCalled();
  });

  it("renders links as anchors", () => {
    render(<ButtonLink href="/contact">Start</ButtonLink>);
    expect(screen.getByRole("link", { name: "Start" })).toHaveAttribute("href", "/contact");
  });
});

describe("ThemeToggle", () => {
  it("starts dark and switches to light, persisting the choice", async () => {
    render(<ThemeToggle />);
    const toggle = screen.getByRole("button", { name: "Switch to light theme" });
    expect(toggle).toHaveAttribute("aria-pressed", "false");

    await userEvent.click(toggle);

    expect(document.documentElement.dataset.theme).toBe("light");
    expect(localStorage.getItem(THEME_STORAGE_KEY)).toBe("light");
    expect(screen.getByRole("button", { name: "Switch to dark theme" })).toHaveAttribute(
      "aria-pressed",
      "true",
    );
  });

  it("still switches when storage throws", async () => {
    vi.spyOn(Storage.prototype, "setItem").mockImplementation(() => {
      throw new Error("blocked");
    });
    render(<ThemeToggle />);
    await userEvent.click(screen.getByRole("button", { name: "Switch to light theme" }));
    expect(document.documentElement.dataset.theme).toBe("light");
    vi.restoreAllMocks();
  });
});

describe("PauseControl", () => {
  it("toggles the global motion state and exposes aria-pressed", async () => {
    render(<PauseControl />);
    const button = screen.getByRole("button", { name: /pause animations/i });
    expect(button).toHaveAttribute("aria-pressed", "false");
    await userEvent.click(button);
    expect(document.documentElement.dataset.motion).toBe("paused");
    expect(screen.getByRole("button", { name: /play animations/i })).toHaveAttribute(
      "aria-pressed",
      "true",
    );
  });
});

describe("MobileMenu", () => {
  function setup(open: boolean) {
    const opener = document.createElement("button");
    document.body.append(opener);
    const ref = createRef<HTMLElement>() as { current: HTMLElement | null };
    ref.current = opener;
    const onClose = vi.fn();
    const view = render(
      <MobileMenu open={open} onClose={onClose} items={primaryNav} returnFocusTo={ref} />,
    );
    return { onClose, opener, view };
  }

  it("is inert while closed so its links are not tabbable", () => {
    setup(false);
    expect(screen.getByRole("dialog", { hidden: true })).toHaveAttribute("inert");
  });

  it("locks scroll, closes on Escape and restores focus to the opener", () => {
    const { onClose, opener, view } = setup(true);
    expect(document.body.style.overflow).toBe("hidden");
    fireEvent.keyDown(document, { key: "Escape" });
    expect(onClose).toHaveBeenCalledTimes(1);
    view.unmount();
    expect(document.body.style.overflow).toBe("");
    expect(opener).toHaveFocus();
  });

  it("wraps Tab from the last control to the opener", () => {
    const { opener } = setup(true);
    const links = screen.getAllByRole("link");
    act(() => links[links.length - 1]!.focus());
    fireEvent.keyDown(document, { key: "Tab" });
    expect(opener).toHaveFocus();
  });
});

describe("FormField", () => {
  it("links label, helper and error to the control", () => {
    render(
      <FormField
        label="Work email"
        helper="We reply here."
        error="Enter a valid work email."
        required
      >
        {(c) => <Input {...c} />}
      </FormField>,
    );
    const input = screen.getByLabelText(/work email/i);
    expect(input).toHaveAttribute("aria-invalid", "true");
    const described = input.getAttribute("aria-describedby")!.split(" ");
    expect(described).toHaveLength(2);
    expect(screen.getByRole("alert")).toHaveTextContent("Error: Enter a valid work email.");
  });
});

describe("state components", () => {
  it("empty state names the situation and the next action", () => {
    render(<EmptyState title="Nothing here yet" action={<a href="/contact">Start a project</a>} />);
    expect(screen.getByText("Nothing here yet")).toBeInTheDocument();
    expect(screen.getByRole("link", { name: "Start a project" })).toBeInTheDocument();
  });

  it("error state is announced and states the problem in words", () => {
    render(<ErrorState title="This page could not load" />);
    expect(screen.getByRole("alert")).toHaveTextContent("This page could not load");
  });
});
