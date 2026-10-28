export type AppEnv = "development" | "staging" | "production";

/**
 * Only the production deployment may be indexed. Development and staging are `noindex` in three
 * places (robots.txt, the robots meta tag and an X-Robots-Tag recommendation in the Nginx config
 * in docs/M2-VPS-READINESS.md). Staging must additionally sit behind HTTP auth, because robots
 * rules do not protect content.
 */
export function isIndexableEnvironment(appEnv: AppEnv): boolean {
  return appEnv === "production";
}

export function pageRobots(appEnv: AppEnv, pageIndexable: boolean) {
  const index = pageIndexable && isIndexableEnvironment(appEnv);
  return { index, follow: index } as const;
}
