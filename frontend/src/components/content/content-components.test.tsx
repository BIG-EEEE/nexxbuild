import { render, screen, within } from "@testing-library/react";
import { describe, expect, it } from "vitest";
import { navItems } from "@/config/navigation";
import type { ProjectSummary, ServiceSummary } from "@/lib/content/schema";
import { Breadcrumbs } from "./breadcrumbs";
import { FaqList } from "./faq-list";
import { PreviewNotice } from "./preview-notice";
import { ProjectCard } from "./project-card";
import { ServiceCard } from "./service-card";
import { TechChips } from "./tech-chips";

const service: ServiceSummary = {
  slug: "mobile-app-development",
  name: "Mobile applications",
  tier: "primary",
  order: 4,
  summary: "Phone-first products.",
  status: "published",
};

const project: ProjectSummary = {
  slug: "qavero",
  name: "Qavero",
  category: "SaaS, automation",
  summary: "A workflow automation platform.",
  cover: {
    url: "/work/qavero-canvas.webp",
    width: 1280,
    height: 800,
    alt: "Qavero workflow canvas",
  },
  services: ["ai-business-automation"],
  order: 3,
  status: "review",
};

describe("navigation", () => {
  it("offers Work only when a project is visible", () => {
    expect(navItems({ hasWork: true }).map((i) => i.label)).toEqual([
      "Services",
      "Work",
      "Stack",
      "Process",
      "Reviews",
      "Contact",
    ]);
    expect(navItems({ hasWork: false }).map((i) => i.label)).toEqual([
      "Services",
      "Stack",
      "Process",
      "Reviews",
      "Contact",
    ]);
  });

  it("keeps the approved homepage order; pages open as pages, sections open the homepage", () => {
    const hrefs = Object.fromEntries(navItems({ hasWork: true }).map((i) => [i.label, i.href]));
    expect(hrefs).toEqual({
      Services: "/services",
      Work: "/work",
      Stack: "/#stack",
      Process: "/#process",
      Reviews: "/#reviews",
      Contact: "/contact",
    });
  });
});

describe("Breadcrumbs", () => {
  it("marks the current page and links the rest", () => {
    render(
      <Breadcrumbs
        items={[
          { name: "Home", href: "/" },
          { name: "Services", href: "/services" },
          { name: "Mobile applications", href: "/services/mobile-app-development" },
        ]}
      />,
    );
    const nav = screen.getByRole("navigation", { name: "Breadcrumb" });
    expect(
      within(nav)
        .getAllByRole("link")
        .map((a) => a.getAttribute("href")),
    ).toEqual(["/", "/services"]);
    expect(within(nav).getByText("Mobile applications")).toHaveAttribute("aria-current", "page");
  });
});

describe("ServiceCard", () => {
  it("is one link to the service page and carries no image", () => {
    render(<ServiceCard service={service} number={4} />);
    const links = screen.getAllByRole("link");
    expect(links).toHaveLength(1);
    expect(links[0]).toHaveAttribute("href", "/services/mobile-app-development");
    expect(screen.queryByRole("img")).not.toBeInTheDocument();
  });
});

describe("ProjectCard", () => {
  it("is one link to the project page with its services read out", () => {
    render(<ProjectCard project={project} serviceNames={["AI and business automation"]} />);
    expect(screen.getAllByRole("link")).toHaveLength(1);
    expect(screen.getByRole("link", { name: /Qavero/ })).toHaveAttribute("href", "/work/qavero");
    expect(screen.getByText("AI and business automation")).toBeInTheDocument();
  });

  it("renders no broken image and no stand-in picture when there is no cover", () => {
    render(<ProjectCard project={{ ...project, cover: null }} />);
    expect(screen.queryByRole("img")).not.toBeInTheDocument();
  });

  it("wraps a very long title instead of overflowing", () => {
    const long = "Internationalisation".repeat(8);
    render(<ProjectCard project={{ ...project, name: long }} />);
    expect(screen.getByRole("heading", { level: 3 }).className).toContain(
      "[overflow-wrap:anywhere]",
    );
  });
});

describe("TechChips", () => {
  it("lists technologies, decorates logos as empty-alt images and renders none for an empty list", () => {
    const { container, rerender } = render(
      <TechChips
        label="Technologies"
        items={[
          { id: "laravel", name: "Laravel", logo: "/tech/color/laravel.svg", label: "Laravel 13" },
          { id: "vite", name: "Vite" },
        ]}
      />,
    );
    const list = screen.getByRole("list", { name: "Technologies" });
    expect(within(list).getAllByRole("listitem")).toHaveLength(2);
    expect(screen.getByText("Laravel 13")).toBeInTheDocument();
    expect(container.querySelectorAll("img")).toHaveLength(1);
    expect(container.querySelector("img")).toHaveAttribute("alt", "");
    rerender(<TechChips label="Technologies" items={[]} />);
    expect(screen.queryByRole("list")).not.toBeInTheDocument();
  });
});

describe("FaqList", () => {
  it("uses native disclosure widgets and renders nothing when empty", () => {
    const { container, rerender } = render(
      <FaqList items={[{ question: "How is the price decided?", answer: "By scope." }]} />,
    );
    expect(container.querySelectorAll("details")).toHaveLength(1);
    expect(screen.getByText("How is the price decided?").closest("summary")).not.toBeNull();
    rerender(<FaqList items={[]} />);
    expect(container.querySelector("details")).toBeNull();
  });
});

describe("PreviewNotice", () => {
  it("says in words that the page is not public", () => {
    render(<PreviewNotice what="project page" />);
    expect(screen.getByRole("note")).toHaveTextContent(/waiting for the owner/i);
    expect(screen.getByText("Preview only")).toBeInTheDocument();
  });
});
