# GraphQLiteBundle

GraphQLiteBundle integrates [GraphQLite] into Symfony applications.

GraphQLite builds a GraphQL API from your PHP code: you add attributes such as
`#[Query]`, `#[Mutation]`, `#[Type]` and `#[Field]` to your classes, and
GraphQLite turns them into a GraphQL schema. There is no schema file to write
and keep in sync.

The bundle takes care of the Symfony side:

- it finds your GraphQL controllers and types in the namespaces you configure
  and gets them from the service container (so autowiring just works);
- it exposes the `/graphql` endpoint;
- it connects GraphQLite to Symfony Security (`#[Logged]`, `#[Right]`,
  `#[Security]`) and can add ready-made `login`/`logout` mutations and a
  `me` query;
- it validates arguments with the Symfony Validator;
- it gives your code access to the Symfony `Request` and handles file uploads;
- it caches the schema and provides a command to dump it.

## Requirements

- PHP 8.1 or higher;
- Symfony 6.4, 7.x or 8.x;
- GraphQLite 8.

## Documentation

New to the bundle? Start with [installation](installation.md) and follow the
[getting started](getting-started.md) tutorial: you will have a working API in a few minutes.

- [Installation](installation.md)
- [Getting Started](getting-started.md)
- [Configuration Reference](configuration.md)
- [Security](security.md)
- [The Request and the GraphQL Context](request-context.md)
- [File Uploads](file-uploads.md)
- [Validation](validation.md)
- [Exploring the API with GraphiQL](graphiql.md)
- [Extending GraphQLite](extending.md)
- [Cache and Performance](cache-and-performance.md)
- [Console Commands](commands.md)
- [Troubleshooting](troubleshooting.md)

This documentation covers what is specific to Symfony. Everything about
writing queries, mutations, types, input types, pagination, error handling,
etc. is described in the [GraphQLite documentation], and works the same way
with this bundle.

[GraphQLite]: https://graphqlite.thecodingmachine.io
[GraphQLite documentation]: https://graphqlite.thecodingmachine.io/docs/
