"""Example: `python -m phone_directory_parser` parses a small sample directory into a temporary database."""

from . import PhoneDirectoryManager


def main():
    import os
    import tempfile

    workdir = tempfile.mkdtemp()
    manager = PhoneDirectoryManager(os.path.join(workdir, 'genealogy.db'))

    # Create sample directory
    sample_content = """
    García, Juan José
    Calle Principal 123
    555-1234567

    Smith, John Robert
    123 Main Street
    555-9876543
    """

    sample_path = os.path.join(workdir, 'sample_dir.txt')
    with open(sample_path, 'w', encoding='utf-8') as f:
        f.write(sample_content)

    result = manager.process_file(sample_path)
    print(f"Processed: {result['total_parsed']} entries")
    print(f"Inserted: {result['inserted']} entries")
    print(f"Language: {result['language_detected']}")

    # Query
    garcia_results = manager.find_by_last_name('García')
    print(f"\nFound {len(garcia_results)} García entries:")
    for entry in garcia_results:
        print(f"  {entry['first_names']} {entry['last_names']}")

    manager.close()


if __name__ == '__main__':
    main()
