/**
 * "We work with:" row for the far end of the footer: five country flags, separated by a vertical
 * bar. The flags are inline SVG (emoji flags render as two letters on Windows). Each flag names its
 * country for assistive technology; the bars are decoration.
 */
const flags = [
  {
    name: "Ghana",
    art: (
      <>
        <rect width="30" height="6.67" fill="#CE1126" />
        <rect y="6.67" width="30" height="6.67" fill="#FCD116" />
        <rect y="13.33" width="30" height="6.67" fill="#006B3F" />
        <polygon
          fill="#000"
          points="15,5.8 15.94,8.71 19,8.7 16.52,10.49 17.47,13.4 15,11.6 12.53,13.4 13.48,10.49 11,8.7 14.06,8.71"
        />
      </>
    ),
  },
  {
    name: "United States",
    art: (
      <>
        <rect width="30" height="20" fill="#fff" />
        {[0, 1, 2, 3].map((i) => (
          <rect key={i} y={i * 5.714} width="30" height="2.857" fill="#B22234" />
        ))}
        <rect width="13" height="10.857" fill="#3C3B6E" />
        {[0, 1, 2].map((row) =>
          [0, 1, 2, 3].map((col) => (
            <circle
              key={`${row}-${col}`}
              cx={2 + col * 3 + (row % 2) * 1.5}
              cy={2.2 + row * 3}
              r="0.6"
              fill="#fff"
            />
          )),
        )}
      </>
    ),
  },
  {
    name: "United Kingdom",
    art: (
      <>
        <rect width="30" height="20" fill="#012169" />
        <path d="M0 0L30 20M30 0L0 20" stroke="#fff" strokeWidth="3.4" />
        <path d="M0 0L30 20M30 0L0 20" stroke="#C8102E" strokeWidth="1.5" />
        <path d="M15 0V20M0 10H30" stroke="#fff" strokeWidth="6" />
        <path d="M15 0V20M0 10H30" stroke="#C8102E" strokeWidth="3.6" />
      </>
    ),
  },
  {
    name: "Germany",
    art: (
      <>
        <rect width="30" height="6.67" fill="#000" />
        <rect y="6.67" width="30" height="6.67" fill="#DD0000" />
        <rect y="13.33" width="30" height="6.67" fill="#FFCE00" />
      </>
    ),
  },
  {
    name: "Italy",
    art: (
      <>
        <rect width="10" height="20" fill="#009246" />
        <rect x="10" width="10" height="20" fill="#fff" />
        <rect x="20" width="10" height="20" fill="#CE2B37" />
      </>
    ),
  },
] as const;

export function WorkWith() {
  return (
    <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
      <p className="m-0 whitespace-nowrap">We work with:</p>
      <ul className="m-0 flex list-none items-center p-0">
        {flags.map((flag, i) => (
          <li key={flag.name} className="flex items-center">
            {i > 0 && (
              <span aria-hidden="true" className="px-2.5 text-border">
                |
              </span>
            )}
            <svg
              role="img"
              aria-label={flag.name}
              viewBox="0 0 30 20"
              width="27"
              height="18"
              className="block rounded-[3px] ring-1 ring-foreground/15"
            >
              <title>{flag.name}</title>
              {flag.art}
            </svg>
          </li>
        ))}
      </ul>
    </div>
  );
}
